<?php
/**
 * OpenAI integration: localized prompts + scene-by-scene orchestration (+enrich, edit, reflection)
 * Multi-model routing per etapă (plan / scene / enrich / edit / reflect).
 * Folosește OPENAI_API_KEY + constantele de model din wp-config.php:
 *   OPENAI_MODEL_PLAN, OPENAI_MODEL_SCENE, OPENAI_MODEL_ENRICH, OPENAI_MODEL_EDIT, OPENAI_MODEL_REFLECT
 * (cu fallback la OPENAI_MODEL pentru compatibilitate).
 */
if (!defined('ABSPATH')) exit;

// ── SAFE DEBUG LOGGER ───────────────────────────────────────────────────────────
if (!function_exists('bs_elog')) {
  function bs_elog(string $tag, $data = null): void {
    if (!defined('BS_OPENAI_DEBUG') || !BS_OPENAI_DEBUG) return;
    $prefix = '['.$tag.'] ';
    if ($data === null) { error_log($prefix.'(no data)'); return; }

    if (is_string($data)) { error_log($prefix.$data); return; }
    if (is_scalar($data)) { error_log($prefix.(string)$data); return; }

    // arrays/objects → JSON sigur + truncare ca să nu umple logul
    $json = function_exists('wp_json_encode')
      ? wp_json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR)
      : json_encode($data, JSON_UNESCAPED_UNICODE);
    if ($json === false) { $json = '<<json_encode_failed>>'; }
    if (strlen($json) > 20000) { $json = substr($json, 0, 20000).'…(truncated)'; }
    error_log($prefix.$json);
  }
}

// ── JSON EXTRACTOR ─────────────────────────────────────────────────────────────
if (!function_exists('bs_extract_json_from_text')) {
  function bs_extract_json_from_text(string $content) {
    $c = trim($content);
    if ($c === '') return null;

    // ```json ... ```
    if (preg_match('/```json\s*(.*?)\s*```/is', $c, $m)) {
      $j = trim($m[1]);
      $o = json_decode($j, true);
      if (is_array($o)) return $o;
    }
    // ``` ... ```
    if (preg_match('/```\s*(.*?)\s*```/is', $c, $m)) {
      $j = trim($m[1]);
      $o = json_decode($j, true);
      if (is_array($o)) return $o;
    }
    // direct
    $o = json_decode($c, true);
    if (is_array($o)) return $o;

    // heuristica „prima { … ultima }”
    $p1 = strpos($c, '{');
    $p2 = strrpos($c, '}');
    if ($p1 !== false && $p2 !== false && $p2 > $p1) {
      $slice = substr($c, $p1, $p2 - $p1 + 1);
      $o2 = json_decode($slice, true);
      if (is_array($o2)) return $o2;
    }
    return null;
  }
}

function bs_estimate_tokens_for_words(int $words): int {
  // ~1.6 tok / cuvânt (sigur pentru RO/EN copii)
  return max(120, (int) round($words * 1.6));
}

function bs_guess_scene_target(array $ctx): array {
  $post_id = (int)($ctx['post_id'] ?? 0);
  $total   = (int)($ctx['target_words'] ?? 1200); // fallback rezonabil
  if ($total < 600) $total = 600;

  // câte scene avem în plan?
  $scenes_cnt = 4;
  if ($post_id) {
    $plan_json = get_post_meta($post_id, '_bs_plan', true);
    $p = $plan_json ? json_decode($plan_json, true) : null;
    if (is_array($p) && !empty($p['scenes']) && is_array($p['scenes'])) {
      $scenes_cnt = max(3, min(6, count($p['scenes'])));
    }
  }

  // rezervă ~10% pentru preface; scalează după band
  $band  = (string)($ctx['age_band'] ?? '5-7');
  $scale = ($band==='3-4') ? 0.45 : (($band==='5-7') ? 0.75 : 1.0);
  $alloc = (int) round($total * 0.90 * $scale);

  $per_scene_words = max(220, (int) floor($alloc / $scenes_cnt)); // min sănătos
  return [$per_scene_words, $scenes_cnt];
}

if (!function_exists('bs_trigger_cover_on_scene1')) {
  function bs_trigger_cover_on_scene1(int $post_id, array $opts = []): bool {
    if (!$post_id || get_post_type($post_id) !== 'story') return false;

    if (get_post_meta($post_id, '_bs_cover_triggered_scene1', true)) return false;
    if (get_post_meta($post_id, 'cover_image', true)) {
      update_post_meta($post_id, '_bs_cover_triggered_scene1', 1);
      return false;
    }

    update_post_meta($post_id, '_bs_cover_triggered_scene1', 1);

    // layout defaults (nu forțăm, lăsăm să poți trece opțiuni din REST)
    $opts = array_merge([
      'size'    => '1024x1536',
      'quality' => 'high',
    ], $opts);

    // IMPORTANT: folosim bs_autocover_for_story pentru dedupe mai sigur (verifică și cover_image)
    if (defined('BS_COVER_ASYNC') && BS_COVER_ASYNC) {
      // decuplează de stream; evenimentul bs_generate_cover_now e deja conectat la bs_generate_cover_now_cb
      wp_schedule_single_event(time() + 1, 'bs_generate_cover_now', [$post_id, $opts]);
    } else {
      // sincronic (recomand doar pe local/dev)
      bs_autocover_for_story($post_id, $opts);
    }
    return true;
  }
}

/** ──────────────────────────────────────────────────────────────────────
 *  MODEL ROUTING (fallback-uri în caz că nu sunt definite în wp-config.php)
 *  ─────────────────────────────────────────────────────────────────── */
if (!defined('OPENAI_MODEL_PLAN'))    define('OPENAI_MODEL_PLAN',    'o4-mini');
if (!defined('OPENAI_MODEL_SCENE'))   define('OPENAI_MODEL_SCENE',   'gpt-4.1');
if (!defined('OPENAI_MODEL_ENRICH'))  define('OPENAI_MODEL_ENRICH',  'gpt-4o');
if (!defined('OPENAI_MODEL_EDIT'))    define('OPENAI_MODEL_EDIT',    'gpt-4.1');
if (!defined('OPENAI_MODEL_REFLECT')) define('OPENAI_MODEL_REFLECT', 'gpt-4o-mini');
if (!defined('BS_AUTOGEN_COVER')) define('BS_AUTOGEN_COVER', true);   // on/off
if (!defined('BS_COVER_ASYNC'))   define('BS_COVER_ASYNC', true);     // true = în background (WP-Cron)
if (!defined('BS_AUTOGEN_COVER_ON_PLAN_READY')) define('BS_AUTOGEN_COVER_ON_PLAN_READY', false); // dezactivat by default
if (!defined('BS_MIN_SCENES_FOR_COVER')) define('BS_MIN_SCENES_FOR_COVER', 1);


// Compatibilitate veche
if (!defined('OPENAI_MODEL')) define('OPENAI_MODEL', OPENAI_MODEL_SCENE);

/** Returnează modelul pentru o etapă (permite override via filter). */
function bs_model_for_stage(string $stage): string {
  $map = [
    'plan'     => OPENAI_MODEL_PLAN,
    'scene'    => OPENAI_MODEL_SCENE,
    'enrich'   => OPENAI_MODEL_ENRICH,
    'edit'     => OPENAI_MODEL_EDIT,
    'reflect'  => OPENAI_MODEL_REFLECT,
  ];
  $model = $map[$stage] ?? OPENAI_MODEL_SCENE;
  if (function_exists('apply_filters')) {
    $model = apply_filters('bs/openai_model', $model, $stage);
  }
  return $model;
}

function bs_openai_price_table(): array {
  $defaults = [
    'o4-mini'     => ['in' => 0.00110, 'out' => 0.00440],
    'gpt-4.1'     => ['in' => 0.00125, 'out' => 0.01000],
    'gpt-4o'      => ['in' => 0.00250, 'out' => 0.01000],
    'gpt-4o-mini' => ['in' => 0.00015, 'out' => 0.00060],
  ];
  $opt = get_option('bs_openai_price_table');
  if (is_array($opt)) {
    foreach ($opt as $model=>$rates) {
      if (is_array($rates)) {
        $in  = isset($rates['in'])  ? (float)$rates['in']  : ($defaults[$model]['in']  ?? 0.60);
        $out = isset($rates['out']) ? (float)$rates['out'] : ($defaults[$model]['out'] ?? 0.60);
        $defaults[$model] = ['in'=>$in,'out'=>$out];
      }
    }
  }
  if (function_exists('apply_filters')) {
    $defaults = apply_filters('bs/openai_price_table', $defaults);
  }
  return $defaults;
}

function bs_openai_price_for(string $model, string $dir): float {
  $table = bs_openai_price_table();
  $model = $table[$model] ?? ['in'=>0.60,'out'=>0.60];
  return (float) ($dir === 'out' ? $model['out'] : $model['in']);
}

function bs_openai_cost_for_usage(string $model, int $promptTokens, int $completionTokens): float {
  $inRate  = bs_openai_price_for($model,'in');
  $outRate = bs_openai_price_for($model,'out');
  $cost = ($promptTokens/1000.0)*$inRate + ($completionTokens/1000.0)*$outRate;
  return (float) round($cost, 6);
}

/** Append usage entry to post meta JSON log and accumulators */
function bs_openai_track_usage(array $ctx, string $stage, string $model, array $raw): void {
  $post_id = (int)($ctx['post_id'] ?? 0);
  if (!$post_id) return;
  $usage = $raw['usage'] ?? null;
  if (!is_array($usage)) return;

  $in  = (int)($usage['prompt_tokens'] ?? 0);
  $out = (int)($usage['completion_tokens'] ?? 0);
  $tot = (int)($usage['total_tokens'] ?? ($in + $out));
  $cost = bs_openai_cost_for_usage($model, $in, $out);

  $logJson = get_post_meta($post_id,'_bs_usage_log', true);
  $logArr  = $logJson ? json_decode($logJson, true) : [];
  if (!is_array($logArr)) $logArr = [];

  $logArr[] = [
    'ts'   => current_time('mysql'),
    'stage'=> $stage,
    'model'=> $model,
    'prompt_tokens'    => $in,
    'completion_tokens'=> $out,
    'total_tokens'     => $tot,
    'rate_in'          => bs_openai_price_for($model,'in'),
    'rate_out'         => bs_openai_price_for($model,'out'),
    'cost'             => $cost,
  ];
  update_post_meta($post_id, '_bs_usage_log', wp_json_encode($logArr));

  // Accumulatori simpli (pentru compat)
  $acc_in  = (int)get_post_meta($post_id,'_bs_tokens_in', true);
  $acc_out = (int)get_post_meta($post_id,'_bs_tokens_out',true);
  update_post_meta($post_id,'_bs_tokens_in',  $acc_in + $in);
  update_post_meta($post_id,'_bs_tokens_out', $acc_out + $out);
}

function bs_child_identity(array $ctx, string $lang): string {
  $name = trim((string)($ctx['child_name'] ?? ''));
  $age  = (int)($ctx['child_age'] ?? 0);
  $sex  = strtolower((string)($ctx['child_sex'] ?? 'unknown'));
  $sex_en = ($sex==='boy'?'boy':($sex==='girl'?'girl':'child'));
  $sex_ro = ($sex==='boy'?'băiat':($sex==='girl'?'fată':'copil'));
  if ($lang === 'ro') {
    $pron = ($sex==='boy'?'el':'ea');
    return "Personajul principal: {$name}, {$age} ani, {$sex_ro}. Folosește exact numele „{$name}” peste tot. Păstrează pronumele: {$pron}. Nu inventa alte nume și nu schimba numele sau genul.";
  } else {
    $pron = ($sex==='boy'?'he':'she');
    return "Main character: {$name}, {$age}-year-old {$sex_en}. Use the exact name “{$name}” throughout. Keep pronouns: {$pron}. Do not invent or change names or gender.";
  }
}

/** ──────────────────────────────────────────────────────────────────────
 *  LOW-LEVEL HTTP către OpenAI (Chat Completions + Structured Outputs)
 *  ─────────────────────────────────────────────────────────────────── */
function bs_openai_http(array $payload): array {
  if (!defined('OPENAI_API_KEY') || !OPENAI_API_KEY) {
    return ['error'=>'Missing OPENAI_API_KEY'];
  }

  // ——— Payload sanity (compat cu modelele noi) ———
  $model = (string)($payload['model'] ?? '');
  // o4 / o3 / 4.1 ignoră temperaturi custom în multe cazuri -> scoatem ca să nu dea 400
  if (preg_match('/^(o4|o3|gpt-4\.1)/i', $model)) {
    unset($payload['temperature'], $payload['top_p'], $payload['presence_penalty'], $payload['frequency_penalty']);
  }
  // max_tokens → max_completion_tokens (dacă doar primul e prezent)
  if (!isset($payload['max_completion_tokens']) && isset($payload['max_tokens'])) {
    $payload['max_completion_tokens'] = $payload['max_tokens'];
    unset($payload['max_tokens']);
  }

  // helper: platează toate formele de message.content într-un string
  $flatten_message = static function(array $msg): string {
    // 1) Structured outputs (json_schema/json_object) – OpenAI pune obiectul în "parsed"
    if (isset($msg['parsed'])) {
      return json_encode($msg['parsed'], JSON_UNESCAPED_UNICODE);
    }

    // 2) Conținut simplu
    if (isset($msg['content']) && is_string($msg['content'])) {
      return $msg['content'];
    }

    // 3) Conținut ca array de părți (multimodal / new API shapes)
    if (isset($msg['content']) && is_array($msg['content'])) {
      $buf = [];
      foreach ($msg['content'] as $part) {
        if (is_string($part)) { $buf[] = $part; continue; }
        if (!is_array($part)) { continue; }

        // text clasic
        if (isset($part['text']) && is_string($part['text'])) {
          $buf[] = $part['text']; continue;
        }
        // output_text
        if (($part['type'] ?? '') === 'output_text' && isset($part['text'])) {
          $buf[] = (string)$part['text']; continue;
        }
        // output_json (poate fi string sau obiect)
        if (($part['type'] ?? '') === 'output_json' && isset($part['json'])) {
          $buf[] = is_string($part['json']) ? $part['json'] : json_encode($part['json'], JSON_UNESCAPED_UNICODE);
          continue;
        }
      }
      $joined = trim(implode('', $buf));
      if ($joined !== '') return $joined;
    }

    // 4) Refusal (rar)
    if (isset($msg['refusal']) && is_string($msg['refusal']) && $msg['refusal']!=='') {
      return $msg['refusal'];
    }

    return '';
  };

  // helper: retry inteligent pe 400 (switch max_*_tokens / scoate temperature / schimbă schema)
  $smart_retry = static function(array &$payload, array $err): bool {
    $msg = strtolower($err['error']['message'] ?? '');
    $prm = $err['error']['param'] ?? '';

    // swap între max_tokens & max_completion_tokens
    if ($prm === 'max_tokens' || strpos($msg, 'max_tokens') !== false) {
      if (isset($payload['max_tokens'])) {
        $payload['max_completion_tokens'] = $payload['max_tokens'];
        unset($payload['max_tokens']);
        return true;
      }
    }
    if ($prm === 'max_completion_tokens' || strpos($msg, 'max_completion_tokens') !== false) {
      if (isset($payload['max_completion_tokens'])) {
        $payload['max_tokens'] = $payload['max_completion_tokens'];
        unset($payload['max_completion_tokens']);
        return true;
      }
    }
    // temperatură neacceptată → scoate toți coeficienții
    if ($prm === 'temperature' || strpos($msg, 'temperature') !== false) {
      unset($payload['temperature'], $payload['top_p'], $payload['presence_penalty'], $payload['frequency_penalty']);
      return true;
    }
    // schema neacceptată → treci pe json_object
    if ($prm === 'response_format' || strpos($msg, 'json_schema') !== false) {
      if (isset($payload['response_format']) && is_array($payload['response_format'])) {
        $payload['response_format'] = ['type' => 'json_object'];
        return true;
      }
    }
    return false;
  };

  $attempts = 0;
  while (true) {
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
      CURLOPT_POST           => true,
      CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Bearer ' . OPENAI_API_KEY,
      ],
      CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT        => 120,
    ]);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) return ['error'=>'OpenAI cURL: '.$err];

    // Succes
    if ($code >= 200 && $code < 300) {
      $res = json_decode($raw, true);
      if (!is_array($res)) return ['error'=>'OpenAI: invalid JSON'];

      $choice = $res['choices'][0] ?? [];
      $msg    = $choice['message'] ?? [];
      $finish = $choice['finish_reason'] ?? null;

      $content = $flatten_message($msg);
      if (!is_string($content)) {
        $content = json_encode($content, JSON_UNESCAPED_UNICODE);
      }
      // niciodată NULL
      $content = (string)$content;

      return ['ok'=>true, 'content'=>$content, 'finish_reason'=>$finish, 'raw'=>$res];
    }

    // 400: un singur retry „deștept”
    if ($code === 400 && $attempts < 1) {
      $attempts++;
      $errj = json_decode($raw, true) ?: [];
      if ($smart_retry($payload, $errj)) {
        continue;
      }
    }

    // Eroare definitivă
    return ['error'=>"OpenAI HTTP $code: $raw"];
  }
}

function bs_model_prefers_completion_tokens(string $model): bool {
  $m = strtolower((string)$model);
  return (strpos($m, 'o4') === 0 || strpos($m, 'o3') === 0); // o4*, o3* → max_completion_tokens
}
function bs_model_fixed_temp(string $model): bool {
  $m = strtolower((string)$model);
  return (strpos($m, 'o4') === 0); // o4* are temperatură „fixă” (doar default)
}

/** Sanitize payload pentru compatibilitate între modele (token key + temperatură + schema) */
function bs_sanitize_chat_payload(array $payload): array {
  $model = (string)($payload['model'] ?? '');

  // Normalizează cheia de tokens per model
  $prefers_completion = bs_model_prefers_completion_tokens($model);
  if ($prefers_completion) {
    if (isset($payload['max_tokens'])) {
      $payload['max_completion_tokens'] = $payload['max_tokens'];
      unset($payload['max_tokens']);
    }
  } else {
    if (isset($payload['max_completion_tokens'])) {
      $payload['max_tokens'] = $payload['max_completion_tokens'];
      unset($payload['max_completion_tokens']);
    }
  }

  // Modele cu temperatură fixă: scoatem parametrii care produc 400
  if (bs_model_fixed_temp($model)) {
    unset($payload['temperature'], $payload['top_p'], $payload['presence_penalty'], $payload['frequency_penalty']);
    // json_schema poate da 400 → folosim json_object
    if (isset($payload['response_format']) && is_array($payload['response_format'])) {
      if (($payload['response_format']['type'] ?? '') === 'json_schema') {
        $payload['response_format'] = ['type' => 'json_object'];
      }
    }
  }

  // Dacă cineva a populat ambele chei, păstrăm doar pe cea corectă
  if ($prefers_completion) {
    unset($payload['max_tokens']);
  } else {
    unset($payload['max_completion_tokens']);
  }

  return $payload;
}

/** ──────────────────────────────────────────────────────────────────────
 *  LOCALIZATION (EN/RO) — roluri îmbunătățite (subtext, motive, show-don’t-tell)
 *  ─────────────────────────────────────────────────────────────────── */
function bs_loc($lang, $key, $vars = []) {
  $L = [
    'en' => [
      'role_author'   => "You are an award-winning children's author. Write clear, purposeful scenes with gentle, age-appropriate tension and one small surprise per scene. Minimize metaphors (at most one simple metaphor per scene). Emphasize cause–effect and show choices that embody the moral. Avoid decorative description; favor strong verbs and relevant details.",
      'role_editor'   => "You are a children's literature line-editor. Polish voice, rhythm, clarity, and causality. Preserve facts/names and cultural sensitivity. Reduce exposition; add concrete sensory detail and action beats.",
      'role_teacher'  => "You are an early literacy teacher. Create 2–3 short reflection questions tied to feelings, choices, and consequences, aligned with the theme/moral.",
      'age_3_4'       => 'Write for ages 3–4: 6–10 word sentences; concrete vocabulary; one idea per sentence; gentle rhythmic repetition; 1–2 characters; explicit reassuring ending.',
      'age_5_7'       => 'Write for ages 5–7: 10–16 word sentences; 3–4 clear scenes (problem → attempt → resolution); 2–3 short dialogue lines per scene; sensory details.',
      'age_8_10'      => 'Write for ages 8–10: 14–22 word sentences; light internal conflict; 3–5 scenes; simple metaphors; choices with consequences.',
      'plan_user'     => "Child: %s (%d y, %s). Interests: %s. Theme/Moral: %s. Word target: %d. %s.\nReturn ONLY JSON with: pretitle, title, preface, scenes[].title, scenes[].goal, scenes[].conflict, scenes[].turn, scenes[].emotional_note.",
      'scene_user'    => "Previous summary (short, for continuity only): %s\nScene target: ~%d words (±30).\n%s\nRules: open with a hook in the first 1–2 sentences, include one small twist at the end of the scene, add 2–3 short dialogue lines, use concrete action-tied details, no filler. At most one simple metaphor. Tie the action to the theme/moral via a clear choice and consequence for the child.",
      'enrich_user'   => "Add %d–%d words consisting only of relevant micro-actions and sensory details that support tension and clarity. No new metaphors, no recap, no decorative description. Keep tone and motifs.",
      'edit_user'     => "Tighten pacing (gently), remove unnecessary metaphors, compress decorative padding, strengthen cause–effect, and surface the moral through actions/choices. Keep names/facts. Return ONLY the final story text.",
      'reflect_user'  => "Create 2–3 short reflection questions for a %d-year-old child about emotions and decisions, matching the theme/moral.",
      'sex_unknown'   => 'neutral',
      'sex_boy'       => 'boy',
      'sex_girl'      => 'girl',
    ],
    'ro' => [
        'role_author' => "Ești un autor premiat de literatură pentru copii. Scrii scene clare, cu ritm bun, cu tensiune blândă potrivită vârstei și o mică surpriză pe scenă. Minimizați metaforele (maxim una simplă pe scenă). Construiți cauza–efect și arată prin acțiuni decizii care susțin morala. Evită descrieri decorative; folosește verbe puternice și detalii relevante.",
        'scene_user' => "Rezumat precedent (foarte scurt, doar pentru continuitate): %s\nȚintă scenă: ~%d cuvinte (±30).\n%s\nReguli: hook în primele 1–2 propoziții (o întrebare sau o mică incertitudine), o surpriză/twist mic pe finalul scenei, 2–3 replici scurte de dialog, detalii concrete legate de acțiune, fără umplutură. Maxim o metaforă simplă. Leagă acțiunea de tema/morala printr-o alegere a copilului și o consecință clară.",
        'enrich_user' => "Adaugă %d–%d cuvinte doar cu micro-acțiuni relevante și detalii senzoriale strict utile pentru tensiune și claritate. Fără metafore noi, fără recapitulări, fără descrieri decorative. Păstrează tonul și motivele.",
        'edit_user' => "Tensionează ușor ritmul (fără a speria), elimină metaforele inutile, comprimă padding-ul descriptiv, clarifică cauza–efect și fă legătura cu morala prin acțiuni/decizii. Păstrează numele/faptele. Întoarce DOAR textul final.",
      'role_editor'   => "Ești editor de literatură pentru copii. Finisezi vocea, ritmul, claritatea și cauzalitatea. Păstrezi numele și faptele. Reduci expunerea; adaugi detalii senzoriale și micro-acțiuni.",
      'role_teacher'  => "Ești profesor de literație timpurie. Creezi 2–3 întrebări scurte de reflecție despre emoții, alegeri și consecințe, aliniate la temă/morală.",
      'age_3_4'       => 'Scrie pentru 3–4 ani: propoziții 6–10 cuvinte; vocabular concret; o idee/propoziție; repetiție ritmică blândă; 1–2 personaje; final explicit, liniștitor.',
      'age_5_7'       => 'Scrie pentru 5–7 ani: propoziții 10–16 cuvinte; 3–4 scene clare (problemă → încercare → rezolvare); 2–3 replici scurte pe scenă; detalii senzoriale.',
      'age_8_10'      => 'Scrie pentru 8–10 ani: propoziții 14–22 cuvinte; conflict intern ușor; 3–5 scene; metafore simple; alegeri cu consecințe.',
      'plan_user'     => "Copil: %s (%d ani, %s). Interese: %s. Temă/Morală: %s. Țintă cuvinte: %d. %s.\nÎntoarce DOAR JSON cu: pretitle, title, preface, scenes[].title, scenes[].goal, scenes[].conflict, scenes[].turn, scenes[].emotional_note.",
      'reflect_user'  => "Creează 2–3 întrebări scurte de reflecție pentru un copil de %d ani, despre emoții și decizii, potrivite temei/moralei.",
      'sex_unknown'   => 'neutru',
      'sex_boy'       => 'băiat',
      'sex_girl'      => 'fată',
    ],
  ];
  $lang = strtolower($lang);
  if (!isset($L[$lang])) $lang = 'en';
  $text = $L[$lang][$key] ?? '';
  if ($vars) $text = vsprintf($text, $vars);
  return $text;
}

function bs_age_rules_loc($lang, $band) {
  $k = 'age_8_10';
  if ($band === '3-4') $k = 'age_3_4';
  elseif ($band === '5-7') $k = 'age_5_7';
  return bs_loc($lang, $k);
}

/** ──────────────────────────────────────────────────────────────────────
 *  UTIL: wordcount + anti-dup paragraf (fix pentru dublările din live)
 *  ─────────────────────────────────────────────────────────────────── */
function bs_wc($text){
  $text = trim(preg_replace('/\s+/u',' ', $text));
  return $text ? count(preg_split('/\s+/u',$text)) : 0;
}

function bs_dedupe_paragraphs(string $text): string {
  $paras = preg_split("/\n{2,}/u", trim($text));
  $seen  = [];
  $out   = [];
  foreach ($paras as $p) {
    $norm = trim(preg_replace('/\s+/u', ' ', $p));
    $h = md5(mb_strtolower($norm));
    if (!isset($seen[$h])) { $out[] = $p; $seen[$h]=1; }
  }
  return trim(implode("\n\n", $out));
}

/** ──────────────────────────────────────────────────────────────────────
 *  PLAN (JSON) — Structured Outputs, cu pretitle/preface
 *  ─────────────────────────────────────────────────────────────────── */
function bs_to_text_list($val): string {
  if (is_array($val)) {
    $flat = [];
    foreach ($val as $v) {
      $v = trim((string)$v);
      if ($v !== '') $flat[] = $v;
    }
    return implode(', ', array_unique($flat));
  }
  $s = trim((string)$val);
  return $s;
}

function bs_llm_plan(array $ctx): array {
  $lang      = (string)($ctx['language'] ?? 'ro');
  $age_band  = (string)($ctx['age_band'] ?? '5-7');
  $age_rules = bs_age_rules_loc($lang, $age_band);

  // Normalizează interese + morală (fără „Array to string”)
  $interests_text = function_exists('bs_to_text_list')
    ? bs_to_text_list($ctx['interests'] ?? '')
    : (is_array($ctx['interests'] ?? null) ? implode(', ', $ctx['interests']) : (string)($ctx['interests'] ?? ''));
  $moral_text = trim((string)($ctx['moral'] ?? ''));

  // Titlu & pretitle rules
  $title_rules = ($lang === 'ro')
    ? "Titlul trebuie să fie original și scurt (2–6 cuvinte), fără formule generice precum „Povestea lui…”, „Aventurile lui…”, „Pățaniile…”. Include un element concret din intrigă și, opțional, numele copilului după „și”. Evită clișee dacă nu apar în poveste. Creează și un «pretitle»."
    : "Title must be original and short (2–6 words). Avoid generic patterns like “The Story of…” / “The Adventures of…”. Ground it in a concrete plot element. Also produce a pretitle.";

  $system = bs_loc($lang,'role_author') . " " . sprintf("Always write in %s.", $lang);

  $user   = bs_loc($lang, 'plan_user', [
    (string)($ctx['child_name'] ?? ''),
    (int)($ctx['child_age'] ?? 7),
    bs_loc($lang, ($ctx['child_sex'] ?? '')==='boy'?'sex_boy':(($ctx['child_sex'] ?? '')==='girl'?'sex_girl':'sex_unknown')),
    $interests_text ?: ($lang==='ro'?'interese generale copii':'kids general interests'),
    $moral_text,
    (int)($ctx['target_words'] ?? 900),
    $age_rules
  ]) . "\n\n" . $title_rules . "\n"
    . (($lang==='ro')
        ? "Evită titluri de forma „Povestea lui {nume}”, „Poveste pentru {nume}”, „Aventurile lui {nume}”."
        : "Avoid titles like “The Story of {name}”, “A Story for {name}”, “The Adventures of {name}”.")
    . "\nReturnează DOAR JSON conform schemei.";

  // ——— Model „safe” pentru structured outputs în Chat Completions
  $orig_model = bs_model_for_stage('plan');
  $safe_model = $orig_model;
  $is_o4 = (stripos($orig_model, 'o4') === 0); // o4, o4-mini etc.

  // Pe o4/o4-mini, mutăm calculat pe gpt-4.1 pentru JSON fiabil
  if ($is_o4) {
    $safe_model = 'gpt-4.1';
  }

  // Helper intern: construiește payload-ul
  $make_payload = static function(string $model, array $rfmt, int $maxTok) use ($system, $user) {
    $p = [
      'model'               => $model,
      'messages'            => [
        ['role'=>'system','content'=>$system],
        ['role'=>'user','content'=>$user],
      ],
      'temperature'         => 0.6,
      'top_p'               => 1,
      'presence_penalty'    => 0.1,
      'frequency_penalty'   => 0.0,
      'max_completion_tokens' => $maxTok,
    ];
    if ($rfmt) { $p['response_format'] = $rfmt; }
    if (function_exists('bs_sanitize_chat_payload')) {
      $p = bs_sanitize_chat_payload($p);
    }
    return $p;
  };

  // Helper intern: încearcă să extragă plan dintr-un răspuns bs_openai_http()
  $extract_plan = static function(array $res) {
    $choice = $res['raw']['choices'][0] ?? [];
    $msg    = $choice['message'] ?? [];

    // 1) Structured outputs: message.parsed
    if (isset($msg['parsed']) && is_array($msg['parsed'])) {
      return $msg['parsed'];
    }

    // 2) bs_openai_http → content (string); încearcă extractorul
    if (!empty($res['content']) && is_string($res['content'])) {
      $obj = bs_extract_json_from_text($res['content']);
      if (is_array($obj)) return $obj;
    }

    // 3) Multimodal parts
    $mc = $msg['content'] ?? null;
    if (is_array($mc)) {
      $buf = [];
      foreach ($mc as $part) {
        if (is_string($part)) { $buf[] = $part; continue; }
        if (is_array($part) && isset($part['text'])) { $buf[] = (string)$part['text']; continue; }
        if (is_array($part) && ($part['type'] ?? '') === 'output_text' && isset($part['text'])) { $buf[] = (string)$part['text']; continue; }
      }
      $joined = trim(implode('', $buf));
      if ($joined !== '') {
        $obj = bs_extract_json_from_text($joined);
        if (is_array($obj)) return $obj;
      }
    }
    return null;
  };

  // ——— Încercarea A: safe_model + json_schema
  $maxTok = 1100;
  $payloadA = $make_payload($safe_model, [
    'type' => 'json_schema',
    'json_schema' => [
      'name'   => 'story_plan',
      'strict' => true,
      'schema' => [
        'type'                 => 'object',
        'additionalProperties' => false,
        'properties' => [
          'pretitle' => ['type'=>'string'],
          'title'    => ['type'=>'string'],
          'preface'  => ['type'=>'string'],
          'scenes'   => [
            'type' => 'array','minItems'=>3,'maxItems'=>6,
            'items' => [
              'type'=>'object','additionalProperties'=>false,
              'properties' => [
                'title'          => ['type'=>'string'],
                'goal'           => ['type'=>'string'],
                'conflict'       => ['type'=>'string'],
                'turn'           => ['type'=>'string'],
                'emotional_note' => ['type'=>'string'],
              ],
              'required' => ['title','goal','conflict','turn','emotional_note'],
            ],
          ],
        ],
        'required' => ['title','scenes'],
      ],
    ],
  ], $maxTok);

  bs_elog('PLAN.model.select', ['orig'=>$orig_model, 'effective'=>$payloadA['model'], 'schema'=>'json_schema']);

  $resA = bs_openai_http($payloadA);
  bs_elog('PLAN.A.shape', [
    'ok'=>!empty($resA['ok']),
    'finish'=>$resA['finish_reason'] ?? null,
    'content_len'=>isset($resA['content']) ? strlen((string)$resA['content']) : null,
    'has_parsed'=>isset($resA['raw']['choices'][0]['message']['parsed']),
  ]);

  // Dacă HTTP OK, dar finish_reason=length & content gol → creștem bugetul și reîncercăm o dată
  if (!empty($resA['ok'])
      && ($resA['finish_reason'] ?? '') === 'length'
      && (empty($resA['content']) || strlen((string)$resA['content']) === 0)) {

    $payloadA2 = $payloadA;
    $payloadA2['max_completion_tokens'] = 1600;
    bs_elog('PLAN.A.retry_on_empty_length', ['max_tokens'=>$payloadA2['max_completion_tokens']]);
    $resA = bs_openai_http($payloadA2);
    bs_elog('PLAN.A.retry.shape', [
      'ok'=>!empty($resA['ok']),
      'finish'=>$resA['finish_reason'] ?? null,
      'content_len'=>isset($resA['content']) ? strlen((string)$resA['content']) : null,
      'has_parsed'=>isset($resA['raw']['choices'][0]['message']['parsed']),
    ]);
  }

  if (!empty($resA['raw']) && !empty($ctx['post_id'])) {
    bs_openai_track_usage($ctx, 'plan', $payloadA['model'], $resA['raw']);
  }

  if (!empty($resA['ok'])) {
    $plan = $extract_plan($resA);
    if (is_array($plan) && !empty($plan['scenes']) && is_array($plan['scenes'])) {
      $plan['title']    = trim((string)($plan['title'] ?? ''));
      $plan['pretitle'] = trim((string)($plan['pretitle'] ?? ''));
      if (function_exists('bs_postprocess_plan_titles')) {
        $plan = bs_postprocess_plan_titles($plan, $ctx);
      }

      $pid = (int)($ctx['post_id'] ?? 0);
        if ($pid) {
            update_post_meta($pid, '_bs_plan', wp_json_encode($plan, JSON_UNESCAPED_UNICODE));
            if (!empty($plan['pretitle'])) update_post_meta($pid, '_bs_pretitle', $plan['pretitle']);
            if (!empty($plan['preface']))  update_post_meta($pid, '_bs_preface',  $plan['preface']);
            // (opțional) nu forțez titlul postării ca să nu-ți stric fluxul
        }

      if (function_exists('do_action')) do_action('bs/plan_ready', $ctx, $plan);

      return ['ok'=>true,'plan'=>$plan,'finish_reason'=>$resA['finish_reason']??null];
    }
  }

  // ——— Încercarea B: safe_model + json_object (tolerant) + „ONLY JSON”
  $payloadB = $make_payload($safe_model, ['type'=>'json_object'], 1100);
  $payloadB['messages'][1]['content'] .= "\n\nReturn ONLY a minified JSON object. No prose, no explanations.";
  bs_elog('PLAN.B.request', ['model'=>$payloadB['model'], 'rfmt'=>'json_object']);

  $resB = bs_openai_http($payloadB);
  bs_elog('PLAN.B.shape', [
    'ok'=>!empty($resB['ok']),
    'finish'=>$resB['finish_reason'] ?? null,
    'content_len'=>isset($resB['content']) ? strlen((string)$resB['content']) : null,
    'has_parsed'=>isset($resB['raw']['choices'][0]['message']['parsed']),
  ]);

  if (!empty($resB['raw']) && !empty($ctx['post_id'])) {
    bs_openai_track_usage($ctx, 'plan', $payloadB['model'], $resB['raw']);
  }

  if (!empty($resB['ok'])) {
    $plan = $extract_plan($resB);
    if (is_array($plan) && !empty($plan['scenes']) && is_array($plan['scenes'])) {
      $plan['title']    = trim((string)($plan['title'] ?? ''));
      $plan['pretitle'] = trim((string)($plan['pretitle'] ?? ''));
      if (function_exists('bs_postprocess_plan_titles')) {
        $plan = bs_postprocess_plan_titles($plan, $ctx);
      }
      if (function_exists('do_action')) do_action('bs/plan_ready', $ctx, $plan);

      return ['ok'=>true,'plan'=>$plan,'finish_reason'=>$resB['finish_reason']??null];
    }
  }

  // ——— Încercarea C: safe_model fără response_format, dar cu instrucțiune strictă „ONLY JSON”
  $payloadC = $make_payload($safe_model, [], 1100);
  $payloadC['messages'][1]['content'] .= "\n\nIMPORTANT: Output ONLY a valid minified JSON object matching the schema. No backticks, no prefix/suffix text.";
  bs_elog('PLAN.C.request', ['model'=>$payloadC['model'], 'rfmt'=>'none']);

  $resC = bs_openai_http($payloadC);
  bs_elog('PLAN.C.shape', [
    'ok'=>!empty($resC['ok']),
    'finish'=>$resC['finish_reason'] ?? null,
    'content_len'=>isset($resC['content']) ? strlen((string)$resC['content']) : null,
  ]);

  if (!empty($resC['raw']) && !empty($ctx['post_id'])) {
    bs_openai_track_usage($ctx, 'plan', $payloadC['model'], $resC['raw']);
  }

  if (!empty($resC['ok'])) {
    $plan = $extract_plan($resC);
    if (is_array($plan) && !empty($plan['scenes']) && is_array($plan['scenes'])) {
      $plan['title']    = trim((string)($plan['title'] ?? ''));
      $plan['pretitle'] = trim((string)($plan['pretitle'] ?? ''));
      if (function_exists('bs_postprocess_plan_titles')) {
        $plan = bs_postprocess_plan_titles($plan, $ctx);
      }
      if (function_exists('do_action')) do_action('bs/plan_ready', $ctx, $plan);

      return ['ok'=>true,'plan'=>$plan,'finish_reason'=>$resC['finish_reason']??null];
    }

    // log de „invalid json” cu payload C
    bs_elog('PLAN.invalid_json.content', (string)($resC['content'] ?? ''));
    bs_elog('PLAN.invalid_json.raw_choice', $resC['raw']['choices'][0] ?? []);
    if (defined('WP_DEBUG') && WP_DEBUG) {
      error_log('[bs_llm_plan] Invalid JSON: ');
    }
  } else {
    bs_elog('PLAN.http.error', $resC);
    if (defined('WP_DEBUG') && WP_DEBUG) {
      error_log('[bs_llm_plan] Error: '.($resC['error']??'unknown'));
    }
  }

  // —— Fallback localizat ——
  $child_name = (string)($ctx['child_name'] ?? '');
  $title_fallback = ($lang==='ro')
    ? 'Matei și o idee neașteptată'
    : sprintf('%s and an Unexpected Idea', $child_name ?: 'The Child');

  $sc_ro = [
    ['title'=>'Camera în dezordine','goal'=>'Să ordoneze cuburile','conflict'=>'Se tot răstoarnă','turn'=>'Găsește o metodă jucăușă','emotional_note'=>'Curiozitate și bucurie'],
    ['title'=>'Turnul înalt','goal'=>'Construiește un turn stabil','conflict'=>'Turnul se clatină','turn'=>'Descoperă ritmul potrivit','emotional_note'=>'Nerăbdare, apoi calm'],
    ['title'=>'Final liniștit','goal'=>'Învățătura despre răbdare','conflict'=>'—','turn'=>'—','emotional_note'=>'Mândrie și liniște'],
  ];
  $sc_en = [
    ['title'=>'A Messy Room','goal'=>'Tidy the blocks','conflict'=>'They keep falling','turn'=>'Finds a playful method','emotional_note'=>'Curiosity and joy'],
    ['title'=>'The Tall Tower','goal'=>'Build a stable tower','conflict'=>'It wobbles','turn'=>'Finds the right rhythm','emotional_note'=>'Impatience, then calm'],
    ['title'=>'Gentle Ending','goal'=>'Lesson about patience','conflict'=>'—','turn'=>'—','emotional_note'=>'Pride and quiet'],
  ];

  $plan_fb = [
    'pretitle' => ($lang==='ro') ? 'Despre răbdare și joc' : 'On patience and play',
    'title'    => $title_fallback,
    'preface'  => ($lang==='ro')
      ? "O poveste scurtă despre cuburi, răbdare și bucuria de a construi."
      : "A short tale about blocks, patience, and the joy of building.",
    'scenes'   => ($lang==='ro') ? $sc_ro : $sc_en,
  ];

  bs_elog('PLAN.fallback', ['post_id'=>$ctx['post_id'] ?? null, 'orig_model'=>$orig_model, 'effective_model'=>$safe_model]);
  if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('[bs_llm_plan] Using fallback plan for story_id='.($ctx['post_id']??'n/a'));
  }
  
  return ['ok'=>true,'plan'=>$plan_fb,'fallback'=>true];
}

/** Detectează titluri generice (RO/EN) și le respinge */
function bs_title_is_generic(string $title, string $lang, string $child_name = ''): bool {
  $t = trim(mb_strtolower($title));
  if ($t === '') return true;

  $patterns_ro = [
    '/^povestea( lui| a)?\s*/u',
    '/^o poveste( despre)?\s*/u',
    '/^aventur(?:a|ile)( lui| ale)?\s*/u',
    '/^pățaniile( lui| ale)?\s*/u',
  ];
  $patterns_en = [
    '/^the story of\s*/u',
    '/^a story (about|for)\s*/u',
    '/^the adventures of\s*/u',
  ];
  foreach (($lang==='ro'?$patterns_ro:$patterns_en) as $rx) {
    if (preg_match($rx, $t)) return true;
  }
  if ($child_name) {
    $cn = mb_strtolower($child_name);
    if ($t === "povestea lui {$cn}" || $t === "poveste despre {$cn}" || $t === "the story of {$cn}") return true;
  }
  // prea lung sau prea vag
  if (mb_strlen($t) > 60) return true;
  return false;
}

/** Pretitle heuristics dacă lipsește */
function bs_make_pretitle(array $ctx, array $plan): string {
  $lang = $ctx['language'];
  $moral = trim((string)($ctx['moral'] ?? ''));
  $interests = trim((string)($ctx['interests'] ?? ''));
  $first_interest = $interests ? trim(preg_split('/[,;|]/u', $interests)[0]) : '';

  if ($lang === 'ro') {
    if ($moral && $first_interest) return "Despre {$moral} și {$first_interest}";
    if ($moral) return "Despre {$moral}";
    if ($first_interest) return "Despre {$first_interest}";
    return "O poveste caldă";
  } else {
    if ($moral && $first_interest) return "On {$moral} and {$first_interest}";
    if ($moral) return "On {$moral}";
    if ($first_interest) return "On {$first_interest}";
    return "A gentle tale";
  }
}

/** Post-procesare: repară titluri generice, asigură pretitle */
function bs_postprocess_plan_titles(array $plan, array $ctx): array {
  $lang  = $ctx['language'];
  $name  = (string)($ctx['child_name'] ?? '');
  $intr  = trim((string)($ctx['interests'] ?? ''));
  $first_interest = $intr ? trim(preg_split('/[,;|]/u', $intr)[0]) : '';

  $title = trim((string)($plan['title'] ?? ''));
  // Dacă e generic, încearcă scene[0].title sau compune unul simplu dar concret
  if (bs_title_is_generic($title, $lang, $name)) {
    $s0 = '';
    if (!empty($plan['scenes'][0]['title'])) {
      $s0 = trim((string)$plan['scenes'][0]['title']);
    }
    if ($s0 && !bs_title_is_generic($s0, $lang, $name)) {
      $title = $s0;
    } else {
      if ($lang === 'ro') {
        if ($name && $first_interest)   $title = "{$name} și " . ucfirst($first_interest);
        elseif ($name)                  $title = "{$name} și o idee nouă";
        elseif ($first_interest)        $title = "O zi cu " . ucfirst($first_interest);
        else                            $title = "Turnul de Cuburi";
      } else {
        if ($name && $first_interest)   $title = "{$name} and the " . ucfirst($first_interest);
        elseif ($name)                  $title = "{$name} and a New Idea";
        elseif ($first_interest)        $title = "A Day with " . ucfirst($first_interest);
        else                            $title = "The Tower of Blocks";
      }
    }
  }
  $plan['title'] = $title;

  // Asigură pretitle
  $pre = trim((string)($plan['pretitle'] ?? ''));
  if ($pre === '') {
    $plan['pretitle'] = bs_make_pretitle($ctx, $plan);
  }

  return $plan;
}


/** ──────────────────────────────────────────────────────────────────────
 *  SCENE WRITE — creativitate ridicată + subtext/motive
 *  ─────────────────────────────────────────────────────────────────── */
function bs_llm_scene(array $ctx, array $scene, string $summary, int $target): array {
    // dacă targetul nu e dat sau e prea mic, derivăm din context
  if ($target <= 0 || $target < 220) {
    list($target, $sceneCount) = bs_guess_scene_target($ctx);
  }
  $tok_budget = min(3800, bs_estimate_tokens_for_words($target));

  $lang      = $ctx['language'];
  $age_rules = bs_age_rules_loc($lang, $ctx['age_band']);
  $identity  = bs_child_identity($ctx, $lang);

  $system = bs_loc($lang,'role_author') . " " . sprintf("Always write in %s.", $lang) . " " .
            "Do not rename the child. Keep proper nouns and gender consistent.";

  // reguli anti-„sirop”: max 1 metaforă simplă, fraze mai scurte, accent pe cauză-efect și decizii
  $style_rules = ($lang==='ro')
    ? "Stil: propoziții clare, fără împodobiri; maxim o metaforă simplă pe scenă; acțiuni concrete; tensiune ușoară; alegeri cu consecințe; fără descrieri lungi ale obiectelor."
    : "Style: crisp sentences, no florid prose; at most one simple metaphor per scene; concrete actions; light tension; choices with consequences; avoid long object descriptions.";

  $userInstr = bs_loc($lang,'scene_user', [ $summary, (int)$target, $age_rules ]);
  $user = [
    'Identity'      => $identity,
    'Theme/Moral'   => $ctx['moral'] ?? '',
    'Guidelines'    => $style_rules,
    'KeepMotifs'    => 'Maintain subtle motifs/subtext from previous scenes.',
    'Scene'         => $scene,
    'HardRules'     => [
      'No repetition of previous events',
      '2–3 short dialogue lines per scene',
      'Concrete sensory details only when they move the plot',
      'No filler',
    ],
  ];

  $model = bs_model_for_stage('scene');
  $payload = [
    'model' => $model,
    'messages' => [
      ['role'=>'system','content'=>$system],
      ['role'=>'user','content'=> json_encode($user, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)],
    ],
    'temperature'       => 0.65,   // ↓ mai puțin „creativ”
    'top_p'             => 1,
    'presence_penalty'  => 0.30,   // ↓ mai puțin derapaj
    'frequency_penalty' => 0.05,
    'max_completion_tokens' => $tok_budget,
  ];

  $payload = bs_sanitize_chat_payload($payload);

  $res = bs_openai_http($payload);
  if (!empty($res['raw'])) {
    bs_openai_track_usage($ctx, 'scene', $model, $res['raw']);
  }
  if (empty($res['ok'])) return $res;

  $clean = bs_dedupe_paragraphs(trim($res['content'] ?? ''));
  return ['ok'=>true,'content'=>$clean,'finish_reason'=>$res['finish_reason']??null];
}


/** ──────────────────────────────────────────────────────────────────────
 *  ENRICH — extensie senzorială (fără evenimente noi)
 *  ─────────────────────────────────────────────────────────────────── */
function bs_llm_enrich(string $lang, string $text, int $need, array $ctx = null): array {
  $age_band = is_array($ctx) ? (string)($ctx['age_band'] ?? '') : '';
  if ($age_band === '3-4') {
    return ['ok' => true, 'content' => $text, 'finish_reason' => 'skipped_enrich_age_3_4'];
  }

  // (Opțional) ușor mai puțin descriptiv și pe 5–7 ani: redu „need” cu ~30%
  if ($age_band === '5-7') {
    $need = max(0, (int) floor($need * 0.7));
    if ($need === 0) {
      return ['ok' => true, 'content' => $text, 'finish_reason' => 'skipped_enrich_need_0'];
    }
  }

  $system = bs_loc($lang,'role_author') . " " . sprintf("Always write in %s.", $lang) . " " .
            "Do not introduce new characters or names. Keep existing proper nouns and gender consistent.";
  $user   = bs_loc($lang,'enrich_user', [ (int)$need, (int)($need+40) ]);

  $model = bs_model_for_stage('enrich');
  $res = bs_openai_http( bs_sanitize_chat_payload([
    'model' => $model,
    'messages' => [
      ['role'=>'system','content'=>$system],
      ['role'=>'user','content'=> json_encode([
        'Enrich' => $user,
        'Text'   => $text,
      ], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)],
    ],
    'temperature'       => 0.6,
    'top_p'             => 0.95,
    'presence_penalty'  => 0.2,
    'frequency_penalty' => 0.1,
    'max_completion_tokens' => 800,
  ]) );

  if (!empty($res['raw']) && is_array($ctx)) {
    bs_openai_track_usage($ctx, 'enrich', $model, $res['raw']);
  }
  if (empty($res['ok'])) return $res;

  $clean = bs_dedupe_paragraphs(trim($res['content'] ?? ''));
  return ['ok'=>true,'content'=>$clean,'finish_reason'=>$res['finish_reason']??null];
}

/** ──────────────────────────────────────────────────────────────────────
 *  EDIT — line edit & coerență
 *  ─────────────────────────────────────────────────────────────────── */
function bs_llm_edit(array $ctx, string $text): array {
  $lang   = $ctx['language'];
  $identity = bs_child_identity($ctx, $lang);
  $system = bs_loc($lang,'role_editor') . " " . sprintf("Always write in %s.", $lang) . " " .
            "Do not change proper nouns or gender. Preserve the child's exact name and pronouns.";
  $user   = bs_loc($lang,'edit_user') . " Păstrează aproximativ aceeași lungime (±10%), nu sintetiza agresiv." . "\n" . $identity;

  $model = bs_model_for_stage('edit');
  $res = bs_openai_http( bs_sanitize_chat_payload([
    'model' => $model,
    'messages' => [
      ['role'=>'system','content'=>$system],
      ['role'=>'user','content'=> json_encode([
        'Instructions'=>$user,
        'Text'=>$text,
      ], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)],
    ],
    'temperature'       => 0.45,
    'top_p'             => 0.9,
    'presence_penalty'  => 0.15,
    'frequency_penalty' => 0.15,
    'max_completion_tokens' => 4000,
  ]) );

  if (!empty($res['raw'])) {
    bs_openai_track_usage($ctx, 'edit', $model, $res['raw']);
  }
  if (empty($res['ok'])) return $res;

  $clean = bs_dedupe_paragraphs(trim($res['content'] ?? ''));
  if (function_exists('do_action')) do_action('bs/story_ready', $ctx, $clean);
  return ['ok'=>true,'content'=>$clean,'finish_reason'=>$res['finish_reason']??null];
}

/** ──────────────────────────────────────────────────────────────────────
 *  REFLECTION — returnează întrebări (JSON sau text), multi-model
 *  ─────────────────────────────────────────────────────────────────── */
function bs_llm_reflection(array $ctx): array {
  $lang   = $ctx['language'];
  $system = bs_loc($lang,'role_teacher') . " " . sprintf("Always write in %s.", $lang);
  $user   = bs_loc($lang,'reflect_user', [ (int)$ctx['child_age'] ]) . ' Theme/Moral: ' . ($ctx['moral'] ?? '');

  $model = bs_model_for_stage('reflect');
  $res = bs_openai_http( bs_sanitize_chat_payload([
    'model' => $model,
    'messages' => [
      ['role'=>'system','content'=>$system],
      ['role'=>'user','content'=>$user],
    ],
    'temperature' => 0.7,
    'top_p'       => 1,
    'max_completion_tokens'  => 500,
    'response_format' => ['type'=>'json_object'],
  ]));

  if (!empty($res['raw'])) {
    bs_openai_track_usage($ctx, 'reflect', $model, $res['raw']);
  }
  if (empty($res['ok'])) return $res;

  $content = trim($res['content'] ?? '');
  $qs = [];
  $json = json_decode($content, true);
  if (is_array($json) && !empty($json['questions']) && is_array($json['questions'])) {
    foreach ($json['questions'] as $q) {
      $q = trim((string)$q);
      if ($q !== '') $qs[] = $q;
    }
  } else {
    foreach (preg_split('/\r?\n/u', $content) as $ln) {
      $ln = trim($ln, "-• \t\n\r\0\x0B");
      if ($ln!=='') $qs[] = $ln;
    }
  }
  return ['ok'=>true,'questions'=>array_values(array_slice($qs,0,3))];
}



/**
 * COVER GENERATION — gpt-image-1
 * - bs_cover_prompt_from_story($post_id, $lang): construiește prompt
 * - bs_openai_image_generate($args): generează imagine (b64) via /v1/images/generations
 * - bs_save_base64_image_to_media(...): salvează PNG în Media Library
 */

function bs_cover_text_blocks(int $post_id): array {
  $pretitle = get_post_meta($post_id, '_bs_pretitle', true)
           ?: get_post_meta($post_id, 'pretitle', true) ?: '';
  $title    = get_the_title($post_id) ?: '';
  $preface  = get_post_meta($post_id, '_bs_preface', true)
           ?: get_post_meta($post_id, 'preface', true) ?: '';

  $child_name = get_post_meta($post_id, '_bs_child_name', true)
             ?: get_post_meta($post_id, 'child_name', true) ?: '';
  $author_id  = (int) get_post_field('post_author', $post_id);
  $author     = $author_id ? get_user_by('id', $author_id) : null;
  if ($author) {
    $first_name = get_user_meta($author_id, 'first_name', true);
    $last_name  = get_user_meta($author_id, 'last_name', true);
    if ($first_name && $last_name) {
      $by = trim($first_name . ' ' . $last_name);
    }
  }

  // Localized byline
  $lang = get_post_meta($post_id, 'language', true) ?: 'ro';
  if ($lang === 'ro') {
    $byline = $child_name ? sprintf('Pentru %s • de %s', $child_name, $by)
                          : sprintf('de %s', $by);
  } else {
    $byline = $child_name ? sprintf('For %s • by %s', $child_name, $by)
                          : sprintf('by %s', $by);
  }

  return [
    'pretitle' => trim($pretitle),
    'title'    => trim($title),
    'preface'  => trim($preface),
    'byline'   => trim($byline),
  ];
}

/** Build a layout-aware, age-appropriate cover prompt (with safe text zones) */
function bs_cover_prompt_from_story(int $post_id, string $lang = 'ro', array $opts = []): array {
  $post = get_post($post_id);
  if (!$post) return ['prompt'=>'', 'scenes_count'=>0];

  // OPTIONS
  $title_zone     = (isset($opts['title_zone'])  && in_array($opts['title_zone'],  ['top','bottom'], true)) ? $opts['title_zone']  : 'top';
  $byline_zone    = (isset($opts['byline_zone']) && in_array($opts['byline_zone'], ['top','bottom'], true)) ? $opts['byline_zone'] : 'bottom';
  $title_pad_pct  = max(8,  min(30, (int)($opts['title_pad_pct']  ?? 22)));
  $byline_pad_pct = max(6,  min(25, (int)($opts['byline_pad_pct'] ?? 14)));
  $negative_text  = "no text, no letters, no captions, no watermark, no signature, no logos";

  // STORY BASICS
  $title    = get_the_title($post_id);
  $content  = wp_strip_all_tags($post->post_content ?: '');
  $moral    = get_post_meta($post_id, 'moral', true) ?: get_post_meta($post_id, '_bs_moral', true);
  $language = $lang ?: (get_post_meta($post_id, 'language', true) ?: 'ro');

  // CHILD META
  $child_id   = (int) (get_post_meta($post_id, '_bs_child_id', true) ?: get_post_meta($post_id, 'child_id', true));
  $child      = $child_id ? get_post($child_id) : null;
  $child_name = $child ? get_the_title($child_id) : '';
  $child_age  = (int) (get_post_meta($child_id, 'child_age', true) ?: get_post_meta($child_id, 'age', true));
  $child_sex  = strtolower( get_post_meta($child_id, 'child_sex', true) ?: get_post_meta($child_id, 'sex', true) ?: 'unknown' );

  // PLAN / SCENES
  $plan_json = get_post_meta($post_id, '_bs_plan', true);
  $scenes    = [];
  if (is_string($plan_json) && $plan_json) {
    $p = json_decode($plan_json, true);
    if (is_array($p) && !empty($p['scenes']) && is_array($p['scenes'])) $scenes = $p['scenes'];
  }
  $scenes_count = is_array($scenes) ? count($scenes) : 0;

  // AGE BAND → COVER STYLE
  $band = '5-7';
  if ($child_age > 0 && $child_age <= 4) $band = '3-4';
  elseif ($child_age >= 8) $band = '8-10';

  $style_lines = [
    '3-4' => "picture book cover, large simple shapes, soft edges, gentle pastel palette, high contrast focal character, minimal background clutter, cozy whimsical style, watercolor+crayon feel",
    '5-7' => "storybook cover, lively composition, soft painterly brushes, warm palette with 2 accent colors, clear focal character, secondary background elements suggesting the setting",
    '8-10'=> "middle-grade illustrated cover, cinematic lighting, richer textures, dynamic perspective, subtle atmospheric depth, a bit more detail and contrast",
  ];
  $child_desc_en = ($child_sex==='boy'?'a 4-7 year-old boy':'a 4-7 year-old girl');
  $child_desc_ro = ($child_sex==='boy'?'un băiat de 4–7 ani':'o fată de 4–7 ani');
  $child_desc = ($language==='ro')
    ? ($child_age ? "un copil de {$child_age} ani".($child_sex!=='unknown' ? ($child_sex==='boy'?', băiat':', fată') : '') : $child_desc_ro)
    : ($child_age ? "a {$child_age}-year-old ".($child_sex==='boy'?'boy':($child_sex==='girl'?'girl':'child')) : $child_desc_en);

  // FOCUS (scene 1) — cu fallback REAL când nu avem scene
  $focus = '';
  if ($scenes_count > 0) {
    $s0   = $scenes[0] ?? [];
    $goal = trim((string)($s0['goal'] ?? ''));
    $conf = trim((string)($s0['conflict'] ?? ''));
    $turn = trim((string)($s0['turn'] ?? ''));
    if ($language==='ro') {
      $focus = "Ilustrează un moment-cheie din prima scenă: ".
               ($child_name ? "{$child_name}" : "un copil")." ".
               ($goal ? "încearcă {$goal}" : "pornește o încercare") .
               ($conf ? ", dar se lovește de {$conf}" : "") .
               ($turn ? ", apoi {$turn}" : "") . ".";
    } else {
      $focus = "Depict a key moment from Scene 1: ".
               ($child_name ? "{$child_name}" : "a child")." ".
               ($goal ? "tries to {$goal}" : "starts a small attempt") .
               ($conf ? ", but faces {$conf}" : "") .
               ($turn ? ", then {$turn}" : "") . ".";
    }
  } else {
    // Fallback: încearcă primul paragraf; dacă nu există, folosește morală + titlu
    $para = trim(preg_split("/\n{2,}/u", $content)[0] ?? '');
    if ($para !== '') {
      $cut = mb_substr($para, 0, 260);
      if (preg_match('/^(.+?[\.!\?…])[^\.!\?…]*$/u', $cut, $m)) $cut = $m[1];
      $focus = ($language==='ro') ? "Moment ilustrat: {$cut}" : "Illustrated moment: {$cut}";
    } else {
      $fallback_bit = $moral ?: ($language==='ro' ? "o aventură caldă" : "a warm little adventure");
      $who = $child_name ?: ($language==='ro' ? 'un copil' : 'a child');
      $focus = ($language==='ro')
        ? "Ilustrează {$who} în centrul acțiunii, surprins într-un moment cheie din {$fallback_bit}."
        : "Depict {$who} at the heart of the action, captured in a key moment from {$fallback_bit}.";
    }
  }

  // MOTIFS (din titlurile scenelor) — opțional
  $motifs = [];
  foreach ($scenes as $s) {
    if (!empty($s['title'])) $motifs[] = trim((string)$s['title']);
    if (count($motifs) >= 3) break;
  }
  $motifs_line = $motifs
    ? (($language==='ro') ? "Motive vizuale (subtile, nu literale): " . implode(' • ', $motifs) . "."
                          : "Subtle visual motifs (not literal): " . implode(' • ', $motifs) . ".")
    : '';

  // BYLINE / MC
  $mc_line = ($language==='ro')
    ? "Personaj central: {$child_desc}".($child_name ? " (numele este „{$child_name}”, dar NU desena text)." : '')."."
    : "Main character: {$child_desc}".($child_name ? " (the name is “{$child_name}”, but do NOT render text)." : '').".";

  // THEME
  $theme_line = $moral ? (($language==='ro') ? "Temă/Morală: {$moral}." : "Theme/Moral: {$moral}.") : '';

  // LAYOUT
  $title_instr_ro = ($title_zone==='top')
    ? "Lasă o zonă liberă în partea SUPERIOARĂ (~{$title_pad_pct}%) fără detalii importante, fețe sau obiecte (fundal simplu)."
    : "Lasă o zonă liberă în partea INFERIOARĂ (~{$title_pad_pct}%) fără detalii importante, fețe sau obiecte (fundal simplu).";
  $byline_instr_ro = ($byline_zone==='bottom')
    ? "Lasă încă o zonă liberă în partea INFERIOARĂ (~{$byline_pad_pct}%) pentru byline."
    : "Lasă încă o zonă liberă în partea SUPERIOARĂ (~{$byline_pad_pct}%) pentru byline.";

  $title_instr_en = ($title_zone==='top')
    ? "Reserve a clean area at the TOP (~{$title_pad_pct}%) with no important details, faces, or objects (simple background)."
    : "Reserve a clean area at the BOTTOM (~{$title_pad_pct}%) with no important details, faces, or objects (simple background).";
  $byline_instr_en = ($byline_zone==='bottom')
    ? "Reserve another clean area at the BOTTOM (~{$byline_pad_pct}%) for the byline."
    : "Reserve another clean area at the TOP (~{$byline_pad_pct}%) for the byline.";

  $layout_instr = ($language==='ro')
    ? "{$title_instr_ro} {$byline_instr_ro} Nu plasa subiectul principal în aceste benzi. Respectă regula treimilor. {$negative_text}. NU desena text."
    : "{$title_instr_en} {$byline_instr_en} Do not place the main subject inside these bands. Use rule of thirds. {$negative_text}. Do NOT draw any text.";

  // Evită tematica „spațiu” din greșeală
  $focus_join = mb_strtolower($focus);
  $mentions_space = (bool) preg_match('/\b(space|planet|moon|rocket|cosmos|galaxy|stele|cosmic|spațiu|planet[ae]?)\b/u', $focus_join);
  $neg_space = $mentions_space ? '' : (($language==='ro')
    ? " Evită cerul nopții, stele, lună, galaxii, nebuloase."
    : " Avoid night sky, stars, moon, galaxies, nebulas.");

  // COVER & STYLE
  $cover_brief  = ($language==='ro')
    ? "Copertă ilustrată pentru o carte pentru copii; compoziție verticală; fără margini dure; lumină caldă; expresii prietenoase."
    : "Illustrated children's book cover; vertical composition; soft edges; warm light; friendly expressions.";
  $style_line   = ($language==='ro') ? "Stil: ".($style_lines[$band] ?? $style_lines['5-7'])."."
                                     : "Style: ".($style_lines[$band] ?? $style_lines['5-7']).".";

  // SEED stabil (înainte de folosire)
  $seed_source = json_encode([
    'post'   => $post_id,
    'title'  => $title,
    'child'  => $child_name,
    'lang'   => $language,
    'focus'  => $focus,
    'motifs' => $motifs,
  ], JSON_UNESCAPED_UNICODE);
  $seed_hash = substr(sha1((string)$seed_source), 0, 16);

  $palettes = [
    'warm amber + teal accents',
    'coral + deep indigo accents',
    'mustard + forest green accents',
    'terracotta + powder blue accents',
    'salmon + slate accents',
    'goldenrod + aubergine accents',
  ];
  $idx = $post_id ? ($post_id % count($palettes)) : (hexdec(substr($seed_hash, 0, 2)) % count($palettes));
  $palette_hint = 'Palette: ' . $palettes[$idx] . '.';
  $uid_hint     = "Non-visual UID: {$seed_hash}. Do NOT render any text or codes.";

  // PROMPT FINAL
  $prompt = trim(implode(' ', array_filter([
    $cover_brief,
    $mc_line,
    $theme_line,
    $motifs_line,
    $focus,
    $style_line,
    $layout_instr . $neg_space,
    $palette_hint,
    $uid_hint,
    "high detail for the main character, cohesive palette, storybook illustration, award-winning children's book quality, cohesive lighting, depth and charm"
  ])));

  // Persist layout + snapshot + hash
  update_post_meta($post_id, '_bs_cover_layout', [
    'title_zone'     => $title_zone,
    'title_pad_pct'  => $title_pad_pct,
    'byline_zone'    => $byline_zone,
    'byline_pad_pct' => $byline_pad_pct,
  ]);
  update_post_meta($post_id, '_bs_cover_prompt_snapshot', $prompt);

  $final_hash = substr(sha1($prompt), 0, 16);
  update_post_meta($post_id, '_bs_cover_prompt_hash', $final_hash);

  error_log('[COVER.PROMPT] post='.$post_id.' scenes='.$scenes_count.' len='.mb_strlen($prompt).' hash='.$final_hash);

  return [
    'prompt'         => $prompt,
    'band'           => $band,
    'language'       => $language,
    'child_id'       => $child_id,
    'child_name'     => $child_name,
    'title_zone'     => $title_zone,
    'title_pad_pct'  => $title_pad_pct,
    'byline_zone'    => $byline_zone,
    'byline_pad_pct' => $byline_pad_pct,
    'prompt_hash'    => $final_hash,
    'scenes_count'   => $scenes_count,
  ];
}



/** Basic image generation (gpt-image-1) */
function bs_openai_image_generate(array $args): array {
  $model   = $args['model']   ?? 'gpt-image-1';
  $prompt  = $args['prompt']  ?? '';
  $size    = $args['size']    ?? '1024x1536'; // portrait
  $quality = $args['quality'] ?? 'high';
  $n       = 1;

  if (!defined('OPENAI_API_KEY') || !OPENAI_API_KEY) {
    return ['error'=>'Missing OPENAI_API_KEY'];
  }
  if (!$prompt) return ['error'=>'Empty prompt'];

  $payload = [
    'model'   => $model,
    'prompt'  => $prompt,
    'size'    => $size,
    'n'       => $n,
    'quality' => $quality,
    // 'response_format' => 'b64_json', // (removed — API does not accept this param anymore)
  ];

  $ch = curl_init('https://api.openai.com/v1/images/generations');
  curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
      'Content-Type: application/json; charset=utf-8',
      'Authorization: Bearer ' . OPENAI_API_KEY,
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 180,
  ]);

  $raw  = curl_exec($ch);
  $err  = curl_error($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  if ($err)  return ['error'=>'OpenAI IMG cURL: '.$err];
  if ($code < 200 || $code >= 300) return ['error'=>"OpenAI IMG HTTP $code: $raw"];

  $res = json_decode($raw, true);

  // Prefer URL (noul comportament)
  if (is_array($res) && !empty($res['data'][0]['url'])) {
    return ['ok'=>true, 'url'=>$res['data'][0]['url'], 'raw'=>$res];
  }
  // Fallback pe b64 (dacă în viitor e disponibil)
  if (is_array($res) && !empty($res['data'][0]['b64_json'])) {
    return ['ok'=>true, 'b64'=>$res['data'][0]['b64_json'], 'raw'=>$res];
  }

  return ['error'=>'OpenAI IMG: invalid response'];
}

function bs_save_image_url_to_media(string $url, int $post_id, string $desc = 'Story cover'): array {
  require_once ABSPATH . 'wp-admin/includes/media.php';
  require_once ABSPATH . 'wp-admin/includes/file.php';
  require_once ABSPATH . 'wp-admin/includes/image.php';

  $attach_id = media_sideload_image($url, $post_id, $desc, 'id');
  if (is_wp_error($attach_id)) {
    return ['error' => $attach_id->get_error_message()];
  }
  return ['ok'=>true, 'id'=>$attach_id, 'url'=>wp_get_attachment_url($attach_id)];
}

/** Save b64 PNG to Media Library and attach to post */
function bs_save_base64_image_to_media(string $b64, int $post_id, string $filename = ''): array {
  $bin = base64_decode($b64);
  if (!$bin) return ['error'=>'Invalid base64'];

  if (!$filename) {
    $filename = 'story-'.$post_id.'-cover-'.date('Ymd-His').'.png';
  }
  $upload = wp_upload_bits($filename, null, $bin);
  if (!empty($upload['error'])) return ['error'=>$upload['error']];

  $filetype = wp_check_filetype( $upload['file'], null );
  $attachment = [
    'post_mime_type' => $filetype['type'] ?: 'image/png',
    'post_title'     => sanitize_file_name( pathinfo($filename, PATHINFO_FILENAME) ),
    'post_content'   => '',
    'post_status'    => 'inherit'
  ];
  $attach_id = wp_insert_attachment( $attachment, $upload['file'], $post_id );
  if ( is_wp_error($attach_id) ) return ['error'=>$attach_id->get_error_message()];

  require_once ABSPATH . 'wp-admin/includes/image.php';
  $attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
  wp_update_attachment_metadata( $attach_id, $attach_data );

  return ['ok'=>true, 'id'=>$attach_id, 'url'=>wp_get_attachment_url($attach_id)];
}

// Rulează efectiv generarea și atașează coperta
function bs_generate_cover_now_cb(int $post_id, array $opts = []) {
  if (!$post_id) return;

  // Evită dublarea
  if (get_post_meta($post_id, '_bs_cover_autogen', true) === 'done') return;

  $layout = get_post_meta($post_id, '_bs_cover_layout', true) ?: [];
  $layout = array_merge([
    'title_zone'      => $opts['title_zone']      ?? 'top',
    'byline_zone'     => $opts['byline_zone']     ?? 'bottom',
    'title_pad_pct'   => $opts['title_pad_pct']   ?? 22,
    'byline_pad_pct'  => $opts['byline_pad_pct']  ?? 14,
  ], $layout);

  $lang = get_post_meta($post_id, 'language', true) ?: 'ro';
  $cp = bs_cover_prompt_from_story($post_id, $lang, $layout);
  update_post_meta($post_id, '_bs_cover_prompt_hash_last', $cp['prompt_hash'] ?? '');
  update_post_meta($post_id, '_bs_cover_scenes_count',     (int)($cp['scenes_count'] ?? 0));

  $prompt = (string)($cp['prompt'] ?? '');
  $scenes_ok = (int)($cp['scenes_count'] ?? 0) >= (int)BS_MIN_SCENES_FOR_COVER;

  // Dacă promptul e prea scurt sau nu avem încă scene, nu genera încă
  if (!$prompt || strlen($prompt) < 120 || !$scenes_ok) {
    update_post_meta($post_id, '_bs_cover_autogen_error', 'prompt_not_ready');
    return;
  }

  // Evită regenerarea cu același prompt
  $last_hash = get_post_meta($post_id, '_bs_cover_prompt_hash_last', true) ?: '';
  $cur_hash  = (string)($cp['prompt_hash'] ?? '');
  if ($last_hash && $cur_hash && $last_hash === $cur_hash && get_post_meta($post_id, 'cover_image', true)) {
    // deja generată pentru acest prompt
    return;
  }

  // Generează
  $img = bs_openai_image_generate([
    'prompt'  => $cp['prompt'],
    'size'    => $opts['size']    ?? '1024x1536',
    'quality' => $opts['quality'] ?? 'high',
  ]);
  if (!empty($img['error'])) {
    update_post_meta($post_id, '_bs_cover_autogen_error', (string)$img['error']);
    return;
  }

  // Salvează în Media Library (prefer URL dacă e disponibil)
  if (!empty($img['url'])) {
    $save = bs_save_image_url_to_media($img['url'], $post_id, 'Story cover');
  } else if (!empty($img['b64'])) {
    $save = bs_save_base64_image_to_media($img['b64'], $post_id);
  } else {
    $save = ['error'=>'No image data returned'];
  }

  if (!empty($save['ok'])) {
    // Folosește coperta ca featured image + meta
    set_post_thumbnail($post_id, (int)$save['id']);
    update_post_meta($post_id, 'cover_image', (string)$save['url']);
    update_post_meta($post_id, '_bs_cover_prompt_hash_last', $cur_hash);
    update_post_meta($post_id, '_bs_cover_autogen', 'done');
  } else {
    update_post_meta($post_id, '_bs_cover_autogen_error', (string)($save['error'] ?? 'save_failed'));
  }
}

if (BS_AUTOGEN_COVER_ON_PLAN_READY) {
  add_action('bs/plan_ready', function(array $ctx, array $plan){
    if (!defined('BS_AUTOGEN_COVER') || !BS_AUTOGEN_COVER) return;
    $post_id = (int)($ctx['post_id'] ?? 0);
    if (!$post_id) return;

    // opțiuni
    $opts = [ 'size'=>'1024x1536', 'quality'=>'high' ];

    // IMPORTANT: nu folosi planul „în aer”. Așteaptă 3–5s, timp în care caller-ul salvează _bs_plan.
    wp_schedule_single_event(time() + 5, 'bs_generate_cover_now', [$post_id, $opts]);
  }, 10, 2);
}


// Executorul pentru WP-Cron
add_action('bs_generate_cover_now', 'bs_generate_cover_now_cb', 10, 2);



/**
 * Generează copertă și o atașează la poveste (featured image + cover_image meta).
 * Rulează sincronic (imediat). Dacă vrei să ruleze „în paralel”, poți muta în WP-Cron.
 */
function bs_autocover_for_story(int $post_id, array $opts = []): array {
  // Fără dublări
  if ( get_post_meta($post_id, '_bs_cover_auto_done', true) ) {
    return ['ok'=>true, 'skipped'=>'already_done'];
  }
  if ( get_post_meta($post_id, 'cover_image', true) ) {
    update_post_meta($post_id, '_bs_cover_auto_done', 1);
    return ['ok'=>true, 'skipped'=>'exists'];
  }

  $lang   = get_post_meta($post_id, 'language', true) ?: 'ro';
  $layout = get_post_meta($post_id, '_bs_cover_layout', true);
  if ( ! is_array($layout) ) $layout = [];
  $opts = array_merge([
    'title_zone'     => $layout['title_zone']     ?? 'top',
    'title_pad_pct'  => $layout['title_pad_pct']  ?? 22,
    'byline_zone'    => $layout['byline_zone']    ?? 'bottom',
    'byline_pad_pct' => $layout['byline_pad_pct'] ?? 14,
    'size'           => '1024x1536',
    'quality'        => 'high',
  ], $opts);

  // Asigură-te că avem cel puțin 1 scenă în plan
  $min_scenes = defined('BS_MIN_SCENES_FOR_COVER') ? (int)BS_MIN_SCENES_FOR_COVER : 1;
  $plan_json  = get_post_meta($post_id, '_bs_plan', true);
  $plan_arr   = $plan_json ? json_decode($plan_json, true) : null;
  $scenes_cnt = (is_array($plan_arr) && !empty($plan_arr['scenes']) && is_array($plan_arr['scenes'])) ? count($plan_arr['scenes']) : 0;

  if ( $scenes_cnt < $min_scenes ) {
    update_post_meta($post_id, '_bs_cover_autogen_error', 'prompt_not_ready');
    return ['error'=>'prompt_not_ready'];
  }

  $pp = bs_cover_prompt_from_story($post_id, $lang, $opts);
  if ( empty($pp['prompt']) || mb_strlen((string)$pp['prompt']) < 120 ) {
    update_post_meta($post_id, '_bs_cover_autogen_error', 'prompt_too_short');
    return ['error'=>'prompt_too_short'];
  }

  $img = bs_openai_image_generate([
    'prompt'  => (string)$pp['prompt'],
    'size'    => $opts['size'],
    'quality' => $opts['quality'],
  ]);
  if ( ! empty($img['error']) ) {
    update_post_meta($post_id, '_bs_cover_autogen_error', (string)$img['error']);
    return ['error'=>(string)$img['error']];
  }

  // Salvează imaginea
  if ( ! empty($img['url']) ) {
    $saved = bs_save_image_url_to_media($img['url'], $post_id, 'Story cover');
  } elseif ( ! empty($img['b64']) ) {
    $saved = bs_save_base64_image_to_media($img['b64'], $post_id, 'story-cover.png');
    } else {
    return ['error'=>'no_image_payload'];
    }
  if ( ! empty($saved['error']) ) return ['error'=>$saved['error']];

  update_post_meta($post_id, 'cover_image', $saved['url']);
  if ( ! has_post_thumbnail($post_id) ) {
    set_post_thumbnail($post_id, (int)$saved['id']);
  }
  update_post_meta($post_id, '_bs_cover_prompt_hash_last', (string)($pp['prompt_hash'] ?? substr(sha1((string)$pp['prompt']),0,16)));
  update_post_meta($post_id, '_bs_cover_scenes_count', (int)$scenes_cnt);
  update_post_meta($post_id, '_bs_cover_auto_done', 1);
  update_post_meta($post_id, '_bs_cover_generated_at', current_time('mysql'));

  return ['ok'=>true, 'id'=>$saved['id'], 'url'=>$saved['url']];
}

/**
 * Trigger automat: de câte ori se actualizează planul (_bs_plan) pentru o poveste
 * și nu există deja o copertă, generăm una.
 */
add_action('updated_post_meta', function($meta_id, $object_id, $meta_key, $_meta_value){
  if ( $meta_key !== '_bs_plan' ) return;
  if ( get_post_type($object_id) !== 'story' ) return;

  // Nu regenera dacă deja există o copertă validă (bazată pe scene)
  if ( get_post_meta($object_id, 'cover_image', true) ) {
    $sc_prev = (int) get_post_meta($object_id, '_bs_cover_scenes_count', true);
    if ( $sc_prev >= (defined('BS_MIN_SCENES_FOR_COVER') ? (int)BS_MIN_SCENES_FOR_COVER : 1) ) {
      return; // copertă deja validă
    }
  }

  // Citește planul tocmai salvat și numără scenele
  $plan_json = get_post_meta($object_id, '_bs_plan', true);
  $plan_arr  = $plan_json ? json_decode($plan_json, true) : null;
  $scenes_cnt = (is_array($plan_arr) && !empty($plan_arr['scenes']) && is_array($plan_arr['scenes']))
    ? count($plan_arr['scenes'])
    : 0;

  if ( $scenes_cnt < (defined('BS_MIN_SCENES_FOR_COVER') ? (int)BS_MIN_SCENES_FOR_COVER : 1) ) {
    // încă prea devreme — nu genera
    return;
  }

  // Avem cel puțin o scenă — putem genera sigur
  bs_autocover_for_story((int)$object_id);
}, 10, 4);



add_action('template_redirect', function(){
  if ( ! is_singular('story') ) return;

  $post_id = (int) get_queried_object_id();
  if ( ! $post_id ) return;

  // dacă există deja copertă, ieșim
  if ( get_post_meta($post_id, 'cover_image', true) ) return;

  // protecție dublare concurentă
  if ( get_post_meta($post_id, '_bs_cover_in_progress', true) ) return;

  // există cel puțin 1 scenă?
  $plan_json = get_post_meta($post_id, '_bs_plan', true);
  $plan_arr  = $plan_json ? json_decode($plan_json, true) : null;
  $scenes_cnt = (is_array($plan_arr) && !empty($plan_arr['scenes']) && is_array($plan_arr['scenes'])) ? count($plan_arr['scenes']) : 0;
  if ( $scenes_cnt < (int) (defined('BS_MIN_SCENES_FOR_COVER') ? BS_MIN_SCENES_FOR_COVER : 1) ) {
    return;
  }

  update_post_meta($post_id, '_bs_cover_in_progress', 1);
  $res = bs_autocover_for_story($post_id);
  delete_post_meta($post_id, '_bs_cover_in_progress');

  if ( ! empty($res['error']) ) {
    if (function_exists('bs_elog')) bs_elog('COVER.view.fail', ['post_id'=>$post_id, 'error'=>$res['error']]);
  }
}, 9);