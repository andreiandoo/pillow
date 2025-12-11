<?php
/**
 * REST API endpoints (namespace: bedtimestories/v1)
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// ==== Helpers: tier & caps ====
function bs_user_tier($uid=null){
  $uid = $uid ?: get_current_user_id();
  $tier = get_user_meta($uid, 'plan_tier', true);
  $tier = $tier ?: 'free'; // free | storyteller | dreamer | collector
  return $tier;
}

// caps minimale pe tier (poți extinde ulterior)
function bs_tier_caps($tier){
  $caps = [
    'free'        => ['stories.view','children.view','children.edit-self','settings.view','settings.edit','usage.view'],
    'storyteller' => ['stories.view','stories.create','children.view','children.edit-self','settings.view','settings.edit','usage.view','books.view-lite'],
    'dreamer'     => ['stories.view','stories.create','children.view','children.edit-self','settings.view','settings.edit','usage.view','books.view','books.create-cover'],
    'collector'   => ['stories.view','stories.create','children.view','children.edit-self','settings.view','settings.edit','usage.view','books.view','books.create-cover','books.print'],
  ];
  return $caps[$tier] ?? $caps['free'];
}
function bs_user_can_cap($cap){
  $tier = bs_user_tier();
  return in_array($cap, bs_tier_caps($tier), true);
}

add_action( 'rest_api_init', function() {
	$ns = 'bedtimestories/v1';

    register_rest_route($ns, '/me/summary', [
        'methods'  => WP_REST_Server::READABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(WP_REST_Request $req){
        $uid = get_current_user_id();
        $tier = bs_user_tier($uid);

        // stories/book counts
        $stories = new WP_Query([
            'post_type'      => 'story',
            'post_status'    => ['publish','draft','pending'],
            'author'         => $uid,
            'posts_per_page' => 1,
            'fields'         => 'ids'
        ]);
        $books = new WP_Query([
            'post_type'      => 'book', // dacă CPT-ul are altă denumire, schimbă aici
            'post_status'    => ['publish','draft','pending'],
            'author'         => $uid,
            'posts_per_page' => 1,
            'fields'         => 'ids'
        ]);
        // children count (meta parent_user_id == uid)
        $children = new WP_Query([
            'post_type'      => 'child',
            'post_status'    => ['publish'],
            'meta_query'     => [[
            'key'   => 'parent_user_id',
            'value' => $uid,
            'compare' => '='
            ]],
            'posts_per_page' => 1,
            'fields'         => 'ids'
        ]);

        // usage sumar (dacă ai deja /me/usage, poți ignora sumarul aici)
        $usage = [
            'tokens' => (int) get_user_meta($uid,'_bs_tokens_month',true),
            'cost'   => (float) get_user_meta($uid,'_bs_cost_month',true),
        ];

        // prefs (language + default_story_length)
        $prefs = [
            'language'             => get_user_meta($uid,'language',true) ?: '',
            'default_story_length' => (int) get_user_meta($uid,'default_story_length',true),
        ];

        return [
            'ok'    => true,
            'tier'  => $tier,
            'caps'  => bs_tier_caps($tier),
            'stats' => [
            'stories'  => (int) $stories->found_posts,
            'books'    => (int) $books->found_posts,
            'children' => (int) $children->found_posts,
            ],
            'usage' => $usage,
            'prefs' => $prefs,
        ];
        }
    ]);
    
	// Prefs
	register_rest_route( $ns, '/me/prefs', array(
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => 'bs_rest_auth',
			'callback'            => function( WP_REST_Request $req ) {
				$uid = get_current_user_id();
				return rest_ensure_response( array(
					'language'              => get_user_meta( $uid, 'language', true ),
					'default_story_length'  => (int) get_user_meta( $uid, 'default_story_length', true ),
				) );
			},
		),
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => 'bs_rest_auth',
			'callback'            => function( WP_REST_Request $req ) {
				$uid = get_current_user_id();
				$lang = sanitize_text_field( $req->get_param('language') );
				$len  = max(600, min(3000, absint( $req->get_param('default_story_length') )));

				if ( $lang ) {
					update_user_meta( $uid, 'language', $lang );
				}
				if ( $len ) {
					update_user_meta( $uid, 'default_story_length', $len );
				}
				return rest_ensure_response( array( 'ok' => true ) );
			},
			'args' => array(
				'language' => array( 'required' => false ),
				'default_story_length' => array( 'required' => false ),
			),
		),
	) );

    register_rest_route( $ns,'/me/usage', [
        'methods'  => 'GET',
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(){
            $uid   = get_current_user_id();
            $tier  = bs_user_tier($uid);

            // allowance per tier (ajustează după produsele tale)
            $allow = [
                'free'        => 4,
                'storyteller' => 30,
                'dreamer'     => 60,
                'collector'   => 120,
            ];
            $limit = $allow[$tier] ?? 4;

            // interval luna curentă
            $tz = wp_timezone();
            $start = (new DateTime('first day of this month 00:00:00', $tz));
            $end   = (new DateTime('last day of this month 23:59:59', $tz));

            // toate story-urile din luna curentă (ale userului)
            $q = new WP_Query([
                'post_type'      => 'story',
                'author'         => $uid,
                'post_status'    => ['publish','draft'],
                'date_query'     => [[
                    'after'     => $start->format('Y-m-d H:i:s'),
                    'before'    => $end->format('Y-m-d H:i:s'),
                    'inclusive' => true,
                ]],
                'fields'         => 'ids',
                'posts_per_page' => -1,
                'no_found_rows'  => true,
            ]);
            $ids = $q->posts ?: [];

            // daily counts
            $daily = [];
            foreach ($ids as $pid){
                $d = get_post_datetime($pid);
                if (!$d) continue;
                $day = $d->setTimezone($tz)->format('Y-m-d');
                $daily[$day] = ($daily[$day] ?? 0) + 1;
            }
            ksort($daily);
            $daily_list = [];
            foreach ($daily as $day=>$cnt) $daily_list[] = ['date'=>$day,'count'=>$cnt];

            // cost & tokens din meta (setate la publish în stream handler)
            $month_tokens = 0;
            $month_cost   = 0.0;
            $covers_count = 0;
            $illustrated_count = 0;

            foreach ($ids as $pid){
                $month_tokens += (int) get_post_meta($pid,'tokens',true);
                $month_cost   += (float) get_post_meta($pid,'story_cost',true);

                // cover = featured image; illustrated = (exemplu) meta _bs_illustrations_count > 0
                if (has_post_thumbnail($pid)) $covers_count++;
                if ((int)get_post_meta($pid,'_bs_illustrations_count',true) > 0) $illustrated_count++;
            }

            // Lifetime (sumă grosieră – poți rafina cu o interogare separată la nevoie)
            $q_all = new WP_Query([
                'post_type'=>'story','author'=>$uid,'post_status'=>['publish','draft'],
                'fields'=>'ids','posts_per_page'=>-1,'no_found_rows'=>true
            ]);
            $l_tokens=0; $l_cost=0.0;
            foreach ($q_all->posts as $pid){
                $l_tokens += (int) get_post_meta($pid,'tokens',true);
                $l_cost   += (float) get_post_meta($pid,'story_cost',true);
            }

            return [
                'plan' => [
                    'tier'              => $tier,
                    'stories_allowed'   => $limit,
                    'stories_used'      => count($ids),
                    'covers_count'      => $covers_count,
                    'illustrated_count' => $illustrated_count,
                ],
                'month' => [
                    'tokens' => $month_tokens,
                    'cost'   => round($month_cost, 4),
                ],
                'lifetime' => [
                    'tokens' => $l_tokens,
                    'cost'   => round($l_cost, 4),
                ],
                'daily' => $daily_list,
            ];
        }
    ]);

    register_rest_route($ns, '/me/subscription', [
        'methods'  => WP_REST_Server::READABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(){
            $uid  = get_current_user_id();
            $tier = bs_user_tier($uid);

            $out = [
                'current' => [
                    'name'   => strtoupper($tier),
                    'renews' => '', // dacă nu ai info
                ],
                'invoices' => [],
            ];

            // Dacă ai Woo Subscriptions
            if (function_exists('wcs_get_users_subscriptions')) {
                $subs = wcs_get_users_subscriptions($uid);
                foreach ($subs as $sub){
                    if (!$sub) continue;
                    $next = $sub->get_date('next_payment');
                    $out['current'] = [
                        'name'   => wc_get_order_item_totals($sub)['order_total']['value'] ? $sub->get_status() : strtoupper($tier),
                        'renews' => $next ? wc_format_datetime( wc_string_to_datetime($next) ) : '',
                    ];
                    break; // prima subs activă e suficient
                }
                // facturi
                if (function_exists('wc_get_orders')) {
                    $orders = wc_get_orders(['customer_id'=>$uid, 'limit'=>24, 'type'=>'shop_order', 'orderby'=>'date', 'order'=>'DESC']);
                    foreach ($orders as $o){
                        $out['invoices'][] = [
                            'id'          => $o->get_id(),
                            'date'        => wc_format_datetime($o->get_date_created()),
                            'desc'        => $o->get_formatted_billing_full_name(),
                            'amount'      => $o->get_formatted_order_total(),
                            'status'      => $o->get_status(),
                            'receipt_url' => function_exists('wc_get_endpoint_url') ? $o->get_view_order_url() : '',
                        ];
                    }
                }
            }

            return $out;
        }
    ]);

    // SUBSCRIPTION Portal (Stripe customer portal, dacă ai helper)
    register_rest_route($ns, '/me/subscription/portal', [
        'methods'  => WP_REST_Server::CREATABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(){
            $uid = get_current_user_id();
            if (function_exists('bs_stripe_billing_portal_url')) {
                $url = bs_stripe_billing_portal_url($uid);
                if ($url) return ['url'=>$url];
            }
            // fallback
            return new WP_Error('no_portal','Billing portal unavailable. Use pricing page.', ['status'=>400]);
        }
    ]);

    register_rest_route($ns, '/me/orders', [
        'methods'  => WP_REST_Server::READABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(){
            if (!function_exists('wc_get_orders')) {
                return ['items'=>[]];
            }
            $uid = get_current_user_id();
            $orders = wc_get_orders([
                'customer_id' => $uid,
                'limit'       => 25,
                'orderby'     => 'date',
                'order'       => 'DESC',
            ]);
            $items = [];
            foreach ($orders as $o){
                $thumb = '';
                $title = 'Custom product';
                $subtitle = '';
                foreach ($o->get_items() as $it){
                    $title = $it->get_name();
                    $pid = $it->get_product_id();
                    if ($pid) $thumb = get_the_post_thumbnail_url($pid, 'thumbnail') ?: $thumb;
                    break;
                }
                $items[] = [
                    'id'     => $o->get_id(),
                    'number' => $o->get_order_number(),
                    'title'  => $title,
                    'subtitle'=>$subtitle,
                    'date'   => wc_format_datetime($o->get_date_created()),
                    'status' => $o->get_status(),
                    'total'  => $o->get_formatted_order_total(),
                    'link'   => $o->get_view_order_url(),
                    'thumb'  => $thumb,
                ];
            }
            return ['items'=>$items];
        }
    ]);

    // ==== My Stories (list) ====
    register_rest_route($ns, '/me/stories', [
        'methods'  => WP_REST_Server::READABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(WP_REST_Request $req){
        $uid   = get_current_user_id();
        $page  = max(1, (int)$req->get_param('page'));
        $pp    = min(50, max(1, (int)$req->get_param('per_page') ?: 10));
        $q = new WP_Query([
            'post_type'      => 'story',
            'post_status'    => ['publish','draft','pending'],
            'author'         => $uid,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'paged'          => $page,
            'posts_per_page' => $pp,
        ]);
        $items = [];
        foreach($q->posts as $p){
            $items[] = [
            'id'     => $p->ID,
            'title'  => get_the_title($p),
            'status' => get_post_status($p),
            'date'   => get_the_date('', $p),
            'link'   => get_permalink($p),
            'tokens' => (int) get_post_meta($p->ID,'tokens',true),
            'cost'   => (float) get_post_meta($p->ID,'story_cost',true),
            'thumb'  => get_the_post_thumbnail_url($p->ID,'medium') ?: '',
            ];
        }
        return [
            'ok'=>true,
            'items'=>$items,
            'total'=>(int)$q->found_posts,
            'pages'=>(int)$q->max_num_pages,
            'page'=>$page
        ];
        }
    ]);

    register_rest_route($ns, '/me/profile', [
        [
            'methods'  => WP_REST_Server::READABLE,
            'permission_callback' => 'bs_rest_auth',
            'callback' => function(WP_REST_Request $req){
                $uid = get_current_user_id();
                return [
                    'first_name' => get_user_meta($uid,'first_name',true) ?: '',
                    'last_name'  => get_user_meta($uid,'last_name',true) ?: '',
                    'email'      => wp_get_current_user()->user_email,
                    'phone'      => get_user_meta($uid,'phone',true) ?: '',
                    'country'    => get_user_meta($uid,'country',true) ?: '',
                    'region'     => get_user_meta($uid,'region',true) ?: '',
                    'city'       => get_user_meta($uid,'city',true) ?: '',
                    'address'    => get_user_meta($uid,'address',true) ?: '',
                ];
            }
        ],
        [
            'methods'  => WP_REST_Server::CREATABLE,
            'permission_callback' => 'bs_rest_auth',
            'callback' => function(WP_REST_Request $req){
                $uid = get_current_user_id();
                $p = $req->get_params();

                // names + email
                if (!empty($p['first_name'])) update_user_meta($uid,'first_name', sanitize_text_field($p['first_name']));
                if (!empty($p['last_name']))  update_user_meta($uid,'last_name',  sanitize_text_field($p['last_name']));
                if (!empty($p['email']) && is_email($p['email'])){
                    wp_update_user(['ID'=>$uid, 'user_email'=>sanitize_email($p['email'])]);
                }

                // address-ish
                foreach (['phone','country','region','city','address'] as $k){
                    if (isset($p[$k])) update_user_meta($uid, $k, sanitize_text_field($p[$k]));
                }
                return ['ok'=>true];
            }
        ],
    ]);

    // PASSWORD (POST)
    register_rest_route($ns, '/me/password', [
        'methods'  => WP_REST_Server::CREATABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(WP_REST_Request $req){
            $uid = get_current_user_id();
            $pw  = (string)$req->get_param('password');
            if (strlen($pw) < 8) return new WP_Error('weak_password','Password too short',[ 'status'=>400 ]);
            wp_set_password($pw, $uid);
            return ['ok'=>true];
        }
    ]);

	// Children
    register_rest_route( $ns, '/children', [
        [
            'methods'             => WP_REST_Server::READABLE,
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_children_list',   // <<— folosește funcția nouă
        ],
        [
            'methods'             => WP_REST_Server::CREATABLE,
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_children_create', // <<— folosește funcția nouă
            'args'                => [
                'child_name' => [ 'required' => false ],
                'child_age'  => [ 'required' => false ],
                'child_sex'  => [ 'required' => false ],
                // compat:
                'name'       => [ 'required' => false ],
                'age'        => [ 'required' => false ],
                'sex'        => [ 'required' => false ],
            ],
        ],
    ] );

	register_rest_route( $ns, '/children/(?P<id>\d+)', [
		[
            'methods'             => WP_REST_Server::READABLE,   // GET
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_children_get',
            'args'                => [ 'id' => [ 'validate_callback' => 'is_numeric' ] ],
        ],
        [
            'methods'             => WP_REST_Server::EDITABLE,   // PUT/PATCH
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_children_update',
            'args'                => [
                'child_name' => [ 'required' => false ],
                'child_age'  => [ 'required' => false ],
                'child_sex'  => [ 'required' => false ],
                // acceptă și sinonime:
                'name'       => [ 'required' => false ],
                'age'        => [ 'required' => false ],
                'sex'        => [ 'required' => false ],
            ],
        ],
        [
            'methods'             => WP_REST_Server::DELETABLE,  // DELETE
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_children_delete',
            'args'                => [ 'id' => [ 'validate_callback' => 'is_numeric' ] ],
        ],
	] );

    // ==== Books (list minimalist) ====
    register_rest_route($ns, '/me/books', [
        'methods'  => WP_REST_Server::READABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback' => function(WP_REST_Request $req){
        if (!bs_user_can_cap('books.view') && !bs_user_can_cap('books.view-lite')) {
            return new WP_Error('forbidden','Tier does not allow viewing books', ['status'=>403]);
        }
        $uid = get_current_user_id();
        $q = new WP_Query([
            'post_type'=>'book',
            'post_status'=>['publish','draft','pending'],
            'author'=>$uid,
            'orderby'=>'date','order'=>'DESC',
            'posts_per_page'=>50
        ]);
        $items=[];
        foreach($q->posts as $p){
            $items[] = [
            'id'=>$p->ID,
            'title'=>get_the_title($p),
            'status'=>get_post_status($p),
            'date'=>get_the_date('', $p),
            'link'=>get_permalink($p),
            'cover'=>get_the_post_thumbnail_url($p,'medium') ?: ''
            ];
        }
        return ['ok'=>true,'items'=>$items];
        }
    ]);

	// Stories
	register_rest_route( $ns, '/stories', array(
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => 'bs_rest_auth',
			'callback'            => 'bs_rest_stories_list',
		),
	) );

    register_rest_route( $ns,'/stories/stream',[
        'methods'  => WP_REST_Server::READABLE,
        'args'     => [
        'story_id' => ['required'=>true],
        'token'    => ['required'=>false],
        ],
        'permission_callback' => function( WP_REST_Request $req ){
        $id  = (int) $req->get_param('story_id');
        $tok = (string) $req->get_param('token');

        // Token valid => OK fără login
        if ($id && $tok) {
            $exp = (int) get_post_meta($id, '_bs_stream_token_exp', true);
            $st  = (string) get_post_meta($id, '_bs_stream_token', true);
            if ($st && hash_equals($st, $tok) && time() <= $exp) {
            return true;
            }
        }

        // Altfel, cere utilizator logat cu drept de edit pe post
        return ( is_user_logged_in() && current_user_can('edit_post', $id) );
        },
        'callback' => 'bs_rest_story_stream_handler'
    ]);

	register_rest_route( $ns, '/stories/(?P<id>\\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => 'bs_rest_auth',
		'callback'            => 'bs_rest_story_detail',
	) );

	register_rest_route( $ns, '/stories/generate', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => 'bs_rest_auth',
		'callback'            => 'bs_rest_story_generate',
	) );

	// Print
	register_rest_route( $ns, '/print/estimate', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => 'bs_rest_auth',
		'callback'            => 'bs_rest_print_estimate',
	) );

	register_rest_route( $ns, '/print/order', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => 'bs_rest_auth',
		'callback'            => 'bs_rest_print_order',
	) );

    register_rest_route( $ns, '/morals', array(
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true', // <— în loc de bs_rest_auth
        'callback'            => function () {
            $q = new WP_Query(array(
                'post_type'      => 'moral',
                'posts_per_page' => 100,
                'post_status'    => 'publish',
                'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
                'order'          => 'ASC',
            ));
            $out = array();
            foreach ($q->posts as $p) {
                $label = $p->post_excerpt ?: $p->post_title;
                // dacă ai o taxonomie pentru tags, o poți citi aici (ex: 'moral_tag')
                $tags  = ''; // implode(', ', wp_get_post_terms($p->ID,'moral_tag',['fields'=>'names']));
                $out[] = array(
                    'id'      => $p->ID,
                    'title'   => get_the_title($p),
                    'excerpt' => $p->post_excerpt ?: '',
                    'label'   => $label,
                    'tags'    => $tags,
                );
            }
            return rest_ensure_response($out);
        },
    ));

    // COVER
    register_rest_route( $ns, '/cover/(?P<id>\d+)', array(
        'methods'             => WP_REST_Server::CREATABLE,
        'permission_callback' => 'bs_rest_auth',
        'callback'            => function( WP_REST_Request $req ){
            $id = absint($req['id']);
            // TODO: gen cover -> salvează media + meta
            $res = bs_generate_cover_for_story( $id ); // implementează funcția ta
            if (isset($res['error'])) return new WP_Error('cover_failed',$res['error'],['status'=>400]);
            return rest_ensure_response($res);
        },
    ));

    register_rest_route( $ns, '/covers/generate', [
        [
            'methods'             => WP_REST_Server::CREATABLE,
            'permission_callback' => 'bs_rest_auth',
            'callback'            => 'bs_rest_cover_generate',
            'args'                => [
                'story_id'       => ['required'=>true],
                'size'           => ['required'=>false], // ex: 1024x1536, 1536x2048
                'quality'        => ['required'=>false], // 'high' (default) | 'hd'
                'variant'        => ['required'=>false], // 1..6 compoziții predefinite
                'force'          => ['required'=>false], // 0/1 — ignoră hash & regenerează
                'child_image_id' => ['required'=>false], // rezervat pt. viitor (image-to-image)
            ],
        ],
    ] );

    // PRINT PDF
    register_rest_route( $ns, '/print/pdf/(?P<id>\d+)', array(
        'methods'             => WP_REST_Server::CREATABLE,
        'permission_callback' => 'bs_rest_auth',
        'args'                => array(
            'size'  => array('required'=>false), // a4 / a5
            'bleed' => array('required'=>false), // mm
            'dpi'   => array('required'=>false),
        ),
        'callback'            => function( WP_REST_Request $req ){
            $id = absint($req['id']);
            $size  = sanitize_text_field( $req->get_param('size') ?: 'a4' );
            $bleed = absint( $req->get_param('bleed') ?: 3 );
            $dpi   = absint( $req->get_param('dpi') ?: 300 );
            $res = bs_render_pdf_for_story($id, compact('size','bleed','dpi')); // implementează tu
            if (isset($res['error'])) return new WP_Error('pdf_failed',$res['error'],['status'=>400]);
            return rest_ensure_response($res);
        },
    ));

    // === Story feedback (GET summary + POST save) ===
    register_rest_route($ns, '/story/(?P<id>\d+)/feedback', [
        [
            'methods'  => WP_REST_Server::READABLE, // GET
            'permission_callback' => 'bs_rest_auth',
            'callback' => function(WP_REST_Request $req){
            $id = absint($req['id']);
            if (!$id || get_post_type($id) !== 'story') {
                return new WP_Error('not_found','Story not found',['status'=>404]);
            }
            $uid = get_current_user_id();
            $all = get_post_meta($id, '_bs_feedback', true);
            $all = is_array($all) ? $all : [];
            $count = count($all);
            $avg = 0.0;
            if ($count) {
                $sum = 0;
                foreach($all as $e){ $sum += (int)($e['rating'] ?? 0); }
                $avg = round($sum / $count, 2);
            }
            // user's own entry (if any)
            $mine = null;
            foreach($all as $e){ if ((int)($e['user_id'] ?? 0) === $uid) { $mine = $e; break; } }
            return [
                'ok' => true,
                'avg' => $avg,
                'count' => $count,
                'mine' => $mine,
            ];
            }
        ],
        [
            'methods'  => WP_REST_Server::CREATABLE, // POST
            'permission_callback' => 'bs_rest_auth',
            'callback' => function(WP_REST_Request $req){
            $id = absint($req['id']);
            if (!$id || get_post_type($id) !== 'story') {
                return new WP_Error('not_found','Story not found',['status'=>404]);
            }
            $uid = get_current_user_id();
            $p   = (array)$req->get_json_params();

            // acceptăm fie slug, fie numeric
            $map  = ['angry'=>1,'sad'=>2,'ok'=>3,'good'=>4,'happy'=>5];
            $slug = sanitize_key($p['mood'] ?? '');
            $rating = isset($p['rating']) ? (int)$p['rating'] : ($map[$slug] ?? 0);
            if ($rating < 1 || $rating > 5) {
                return new WP_Error('invalid_rating','Rating must be 1..5',['status'=>422]);
            }

            $message = trim( wp_kses_post( (string)($p['message'] ?? '') ) );
            $message = mb_substr($message, 0, 1000);

            $entry = [
                'user_id' => $uid,
                'rating'  => $rating,
                'mood'    => $slug ?: array_search($rating, $map, true) ?: 'ok',
                'message' => $message,
                'time'    => current_time('mysql'),
                'ip'      => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '',
            ];

            $all = get_post_meta($id, '_bs_feedback', true);
            $all = is_array($all) ? $all : [];
            $replaced = false;
            foreach($all as $i=>$e){
                if ((int)($e['user_id'] ?? 0) === $uid) { $all[$i] = $entry; $replaced = true; break; }
            }
            if (!$replaced) { $all[] = $entry; }

            update_post_meta($id, '_bs_feedback', $all);

            // denormalizate pt. afișare rapidă
            $count = count($all);
            $sum   = 0;
            foreach($all as $e){ $sum += (int)($e['rating'] ?? 0); }
            $avg = $count ? round($sum/$count, 2) : 0.0;
            update_post_meta($id, '_bs_feedback_avg',   $avg);
            update_post_meta($id, '_bs_feedback_count', $count);

            return ['ok'=>true,'avg'=>$avg,'count'=>$count,'entry'=>$entry];
            }
        ],
    ]);
} );

/** Auth */
function bs_rest_auth() { return is_user_logged_in(); }

/** CHILDREN **/
if ( ! function_exists('bs_child_to_api') ) {
    function bs_child_to_api($post) {
        $pid = is_object($post) ? $post->ID : (int)$post;
        return [
            'id'   => $pid,
            'name' => get_the_title($pid),
            'age'  => (int) get_post_meta($pid, 'age', true),
            'sex'  => get_post_meta($pid, 'sex', true) ?: 'unknown',
            'link' => get_permalink($pid),
        ];
    }
}

if ( ! function_exists('bs_rest_children_get') ) {
    function bs_rest_children_get( WP_REST_Request $req ) {
        $uid = get_current_user_id();
        $id  = (int) $req['id'];
        $p   = get_post($id);

        if ( ! $p || $p->post_type !== 'child' || (int)$p->post_author !== $uid ) {
            return new WP_Error('not_found', 'Child not found', [ 'status' => 404 ]);
        }
        return bs_child_to_api($p);
    }
}

if ( ! function_exists('bs_rest_children_update') ) {
    function bs_rest_children_update( WP_REST_Request $req ) {
        $uid = get_current_user_id();
        $id  = (int) $req['id'];
        $p   = get_post($id);

        if ( ! $p || $p->post_type !== 'child' || (int)$p->post_author !== $uid ) {
            return new WP_Error('not_found', 'Child not found', [ 'status' => 404 ]);
        }

        $params = $req->get_params();
        $name = isset($params['child_name']) ? $params['child_name'] : ( $params['name'] ?? null );
        $age  = isset($params['child_age'])  ? $params['child_age']  : ( $params['age']  ?? null );
        $sex  = isset($params['child_sex'])  ? $params['child_sex']  : ( $params['sex']  ?? null );

        $updated = false;

        if ( $name !== null ) {
            $name = sanitize_text_field($name);
            wp_update_post([ 'ID' => $id, 'post_title' => $name ]);
            $updated = true;
        }
        if ( $age !== null ) {
            $age = (int)$age;
            if ( $age > 0 ) {
                update_post_meta($id, 'age', $age);
                $updated = true;
            }
        }
        if ( $sex !== null ) {
            $sex = sanitize_key($sex);
            if ( ! in_array($sex, [ 'unknown', 'boy', 'girl' ], true) ) $sex = 'unknown';
            update_post_meta($id, 'sex', $sex);
            $updated = true;
        }

        if ( ! $updated ) {
            return new WP_Error('no_changes', 'No valid fields to update', [ 'status' => 400 ]);
        }

        return bs_child_to_api($id);
    }
}

if ( ! function_exists('bs_rest_children_delete') ) {
    function bs_rest_children_delete( WP_REST_Request $req ) {
        $uid = get_current_user_id();
        $id  = (int) $req['id'];
        $p   = get_post($id);

        if ( ! $p || $p->post_type !== 'child' || (int)$p->post_author !== $uid ) {
            return new WP_Error('not_found', 'Child not found', [ 'status' => 404 ]);
        }

        // Prefer trash (reversibil)
        $r = wp_trash_post($id);
        if ( ! $r || is_wp_error($r) ) {
            return new WP_Error('delete_failed', 'Could not delete child', [ 'status' => 500 ]);
        }

        return [ 'deleted' => true, 'id' => $id ];
    }
}


if ( ! function_exists('bs_rest_children_list') ) {
    function bs_rest_children_list( WP_REST_Request $req ) {
        $uid = get_current_user_id();
        if ( ! $uid ) return new WP_Error('forbidden', 'Not logged in', [ 'status' => 401 ]);

        // ACF relationship poate salva fie ID numeric, fie 'user_123', fie serializat.
        $uid_num  = (string) $uid;
        $uid_acf  = 'user_' . $uid;
        $like_num = '"' . $uid_num . '"';
        $like_acf = '"' . $uid_acf . '"';

        $q = new WP_Query([
        'post_type'      => 'child',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'no_found_rows'  => true,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'meta_query'     => [
            'relation' => 'OR',
            [ 'key' => 'parent_user_id', 'value' => $uid_num, 'compare' => '='     ],
            [ 'key' => 'parent_user_id', 'value' => $uid_acf, 'compare' => '='     ],
            [ 'key' => 'parent_user_id', 'value' => $like_num, 'compare' => 'LIKE' ],
            [ 'key' => 'parent_user_id', 'value' => $like_acf, 'compare' => 'LIKE' ],
        ],
        ]);

        return array_map('bs_child_to_api', $q->posts ?: []);
    }
}

if ( ! function_exists('bs_rest_children_create') ) {
  function bs_rest_children_create( WP_REST_Request $req ) {
    $uid = get_current_user_id();
    if ( ! $uid ) return new WP_Error('forbidden', 'Not logged in', [ 'status' => 401 ]);

    $p = $req->get_params();
    $name = sanitize_text_field( $p['child_name'] ?? $p['name'] ?? '' );
    $age  = (int) ($p['child_age']  ?? $p['age']  ?? 0);
    $sex  = sanitize_key( $p['child_sex']  ?? $p['sex']  ?? 'unknown' );
    if ($name==='') return new WP_Error('invalid_param', 'child_name is required', [ 'status' => 400 ]);
    if ($age<=0)    return new WP_Error('invalid_param', 'child_age must be positive', [ 'status' => 400 ]);
    if (!in_array($sex, ['unknown','boy','girl'], true)) $sex = 'unknown';

    $pid = wp_insert_post([
      'post_type'   => 'child',
      'post_status' => 'publish',
      'post_title'  => $name,
      'post_author' => $uid, // optional, îl lăsăm tot pe user
    ], true);
    if ( is_wp_error($pid) ) return $pid;

    update_post_meta($pid, 'age',  $age);
    update_post_meta($pid, 'sex',  $sex);
    delete_post_meta($pid, 'parent_user_id');
    add_post_meta($pid, 'parent_user_id', (string)$uid);          // numeric
    add_post_meta($pid, 'parent_user_id', 'user_'.$uid);  // compat ACF

    return bs_child_to_api($pid);
  }
}

/** STORIES **/
function bs_rest_stories_list( WP_REST_Request $req ) {
	$user_id = get_current_user_id();
	$q = new WP_Query( array(
		'post_type'      => 'story',
		'posts_per_page' => 20,
		'post_status'    => 'any',
		'author'         => $user_id,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );

	$data = array();
	foreach ( $q->posts as $p ) {
		$data[] = array(
			'id'    => $p->ID,
			'title' => get_the_title($p),
			'link'  => get_permalink($p),
			'date'  => get_the_date( '', $p ),
		);
	}
	return rest_ensure_response( $data );
}

function bs_rest_story_detail( WP_REST_Request $req ) {
	$user_id = get_current_user_id();
	$id = absint( $req['id'] );
	$p = get_post( $id );
	if ( ! $p || 'story' !== $p->post_type || intval($p->post_author) !== $user_id ) {
		return new WP_Error('not_found', 'Story not found', array('status'=>404));
	}
	return rest_ensure_response( array(
		'id'      => $p->ID,
		'title'   => get_the_title($p),
		'content' => apply_filters('the_content', $p->post_content),
	) );
}

function bs_rest_story_generate( WP_REST_Request $req ) {
	$user_id  = get_current_user_id();
	$child_id = absint( $req->get_param('child_id') );

    $new_interests = (array) $req->get_param('interests'); // de la formular
    if (!empty($new_interests)) {
    // suprascrie pe child
    if ( function_exists('update_field') ) update_field('child_interests', $new_interests, $child_id);
    else update_post_meta($child_id,'child_interests',$new_interests);
    }

	$moral_id   = absint( $req->get_param('moral_id') );
	$moral_text = trim( (string) $req->get_param('moral_text') );

	if ( ! $child_id || ! $moral_text ) {
		return new WP_Error('invalid_params','Missing child_id or moral', ['status'=>422]);
	}

	$user_lang = get_user_meta( $user_id, 'language', true );
	$user_len  = intval( get_user_meta( $user_id, 'default_story_length', true ) );

	$language  = sanitize_text_field( $req->get_param('language') ?: ( $user_lang ?: 'en' ) );
	$words     = intval( $req->get_param('words') ?: ( $user_len ?: 900 ) );
	$age_band  = $req->get_param('age_band') ?: ( $words <= 900 ? '5-7' : '8-10' );
	$parent    = sanitize_text_field( (string) $req->get_param('parent_name') );

	// Fetch child meta (ACF or post meta)
	$child_name = get_post_meta($child_id,'child_name',true) ?: get_the_title($child_id);
	$child_age  = (int) ( get_post_meta($child_id,'age',true)
                    ?:  get_post_meta($child_id,'child_age',true)
                    ?:  7 );
	$child_sex  = (string) ( get_post_meta($child_id,'sex',true)
                      ?:    get_post_meta($child_id,'child_sex',true)
                      ?:    'unknown' );
	$interestsA = (array) ( get_post_meta($child_id,'child_interests',true)
                      ?:   get_post_meta($child_id,'interests',true)
                      ?:   [] );
	$interests  = implode(', ', array_map('sanitize_text_field', $interestsA));
    if ($child_age <= 4)      { $age_band = '3-4'; }
    elseif ($child_age <= 7 ) { $age_band = '5-7'; }
    else                      { $age_band = '8-10'; }

	$title = sprintf( __('Story for %s','bedtimestories'), $child_name );

	$draft = bs_story_create_draft( $user_id, [
		'title'        => $title,
		'child_id'     => $child_id,
		'child_name'   => $child_name,
		'child_age'    => $child_age,
		'child_sex'    => in_array($child_sex,['boy','girl'],true)? $child_sex : 'unknown',
		'interests'    => $interests,
		'moral'        => $moral_text,
		'target_words' => max(600, min(3000, $words)),
		'language'     => $language,
		'age_band'     => $age_band,
		'parent_name'  => $parent,
	] );
	if ( isset($draft['error']) ) {
		return new WP_Error('create_failed', $draft['error'], ['status'=>500]);
	}
	$id = (int)$draft['id'];

    if ( $moral_id ) {
		$moral_post = get_post( $moral_id );
		if ( $moral_post && $moral_post->post_type === 'moral' ) {
			$moral_text = $moral_text ?: ( $moral_post->post_excerpt ?: $moral_post->post_title );
		}
        update_post_meta( $id, '_bs_moral_id', $moral_id );
	}

	$live_url = home_url('/story/live/'.$id.'/');

    $token = wp_generate_password(24, false, false);
    update_post_meta($id, '_bs_stream_token', $token);
    update_post_meta($id, '_bs_stream_token_exp', time() + 30 * 60);

	return rest_ensure_response([
		'id'       => $id,
		'live_url' => $live_url,
		'status'   => 'draft_created',
	]);
}

function bs_rest_story_stream_handler( WP_REST_Request $req ) {
	$post_id = (int)$req->get_param('story_id');

    // IMPORTANT: permission-ul a fost verificat deja în permission_callback
    // Nu mai cerem current_user_can() aici, altfel token-ul pică.
    if ( ! $post_id ) {
        return new WP_Error('bad_request','Missing story_id',['status'=>400]);
    }

    // (opțional, dar util): antete no-cache explícite
    @ignore_user_abort(true);
    @set_time_limit(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    nocache_headers();
    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-cache, no-transform');
    header('X-Accel-Buffering: no');
    echo str_repeat(' ', 2048)."\n"; flush();

    $ctx = [
        'child_name'   => get_post_meta($post_id,'_bs_child_name',true),
        'child_age'    => (int) get_post_meta($post_id,'_bs_child_age',true),
        'child_sex'    => get_post_meta($post_id,'_bs_child_sex',true) ?: 'unknown',
        'interests'    => get_post_meta($post_id,'_bs_interests',true),
        'moral'        => get_post_meta($post_id,'_bs_moral',true),
        'target_words' => (int) get_post_meta($post_id,'_bs_target_words',true) ?: 900,
        'language'     => get_post_meta($post_id,'_bs_language',true) ?: 'en',
        'age_band'     => get_post_meta($post_id,'_bs_age_band',true) ?: '5-7',
    ];

    $send = function($type,$payload){
        echo "data: ". json_encode(['type'=>$type] + $payload, JSON_UNESCAPED_UNICODE) . "\n\n";
        @ob_flush(); @flush();
    };

	// PLAN
	$planRes = bs_llm_plan($ctx);
    if (!empty($planRes['fallback']) && function_exists('error_log')) {
        error_log('[SSE] Plan fell back to default for story '.$post_id);
    }
	if ( empty($planRes['ok']) ) { $send('error',['message'=>$planRes['error']??'Plan failed']); return; }
	$plan  = $planRes['plan'];
	$title = isset($plan['title']) ? wp_strip_all_tags($plan['title']) : sprintf(__('Story for %s','bedtimestories'), $ctx['child_name']);
	wp_update_post(['ID'=>$post_id,'post_title'=>$title]);

    /** ———— ADĂUGĂ AICI (înainte de $plan_html) ———— */
    $pretitle = isset($plan['pretitle']) ? wp_strip_all_tags($plan['pretitle']) : '';
    $preface  = isset($plan['preface'])  ? trim( wp_strip_all_tags($plan['preface']) ) : '';
    if ($pretitle) update_post_meta($post_id, '_bs_pretitle', $pretitle);
    if ($preface)  update_post_meta($post_id, '_bs_preface',  $preface);
    /** ———— SFÂRȘIT ADAOS ———— */

	$plan_html = '<section class="story-plan"><h2>'.esc_html__('Plan','bedtimestories').'</h2><ol>';
	foreach ($plan['scenes'] as $s) {
		$t = esc_html($s['title'] ?? 'Scene');
		$plan_html .= "<li><strong>{$t}</strong></li>";
	}
	$plan_html .= '</ol></section>';
	$send('plan', [
        'html'     => $plan_html,
        'title'    => $title,
        'pretitle' => $pretitle,
        'preface'  => $preface,
    ]);

	// SCENES
	$scenes = $plan['scenes']; $n = count($scenes);
    $evId   = 1;
	$target = max(600,(int)$ctx['target_words']); $budget = (int) floor($target / max(6,$n));
	$summary = ''; $full_text = '';
    echo "id: ".($evId++)."\n";

	foreach ($scenes as $idx=>$scene) {
        $send('status', [
            'message'  => 'Writing…',
            'next'     => sprintf('Scene %d/%d: %s', $idx+1, $n, wp_strip_all_tags($scene['title'] ?? '')),
        ]);
        echo "id: ".($evId++)."\n";

		$sceneRes = bs_llm_scene($ctx,$scene,$summary,$budget);
		if ( empty($sceneRes['ok']) ) { $send('error',['message'=>$sceneRes['error']??'Scene failed']); return; }
		$txt = trim($sceneRes['content']);
		$wc  = preg_match_all('/\b[\p{L}\p{N}\'’-]+\b/u',$txt,$m);

		if ($wc < max(120,$budget-50)) {
			$need = max(60,$budget-$wc);
			$enr = bs_llm_enrich($ctx['language'], $txt, $need, $ctx);
			if (!empty($enr['ok'])) $txt .= "\n\n" . trim($enr['content']);
		}

		if ($idx===0) {
			$paras = preg_split("/\n{2,}/", $txt);
			$first = array_slice($paras,0,2);
			$rest  = array_slice($paras,2);
			//$send('para', ['html'=> (function_exists('bs_format_story_text')? bs_format_story_text(implode("\n\n",$first)) : '<p>'.esc_html(implode("\n\n",$first)).'</p>') ]);
            $send('para', [
                'html'     => (function_exists('bs_format_story_text')? bs_format_story_text(implode("\n\n",$first)) : '<p>'.esc_html(implode("\n\n",$first)).'</p>'),
                'seq'      => $idx,
                'total'    => $n,
                'subtitle' => (string)($scene['title'] ?? ''),
            ]);
            echo "id: ".($evId++)."\n";

			if (!empty($rest)) $send('para',['html'=> (function_exists('bs_format_story_text')? bs_format_story_text(implode("\n\n",$rest)) : '<p>'.esc_html(implode("\n\n",$rest)).'</p>') ]);

            // marchează pentru audit (opțional)
            if (!get_post_meta($post_id, '_bs_scene1_done', true)) {
                update_post_meta($post_id, '_bs_scene1_done', current_time('mysql'));
            }

            // declanșează o singură dată (idempotent prin meta internă)
            if (function_exists('bs_trigger_cover_on_scene1')) {
                // poți suprascrie layout/quality aici dacă vrei
                bs_trigger_cover_on_scene1($post_id, ['size'=>'1024x1536','quality'=>'high']);
            } else {
                // fallback dacă helperul nu e încă încărcat
                if (defined('BS_COVER_ASYNC') && BS_COVER_ASYNC) {
                    wp_schedule_single_event(time()+1, 'bs_generate_cover_now', [$post_id, ['size'=>'1024x1536','quality'=>'high']]);
                } else {
                    bs_autocover_for_story($post_id, ['size'=>'1024x1536','quality'=>'high']);
                }
            }
		} else {
			$send('para', ['html'=> (function_exists('bs_format_story_text')? bs_format_story_text($txt) : '<p>'.esc_html($txt).'</p>') ]);
		}

		$full_text .= ($full_text? "\n\n***\n\n" : ''). $txt;
		$summary    = mb_substr(strip_tags($full_text),0,800);
	}

	// EDIT
	$edit = bs_llm_edit($ctx,$full_text);
	$final_text = !empty($edit['ok']) ? trim($edit['content']) : $full_text;
    $final_text = preg_replace('/^###\s*(.+)$/m', '<h3 class="scene-subtitle">$1</h3>', $final_text);
	$final_html = function_exists('bs_format_story_text') ? bs_format_story_text($final_text) : '<p>'.esc_html($final_text).'</p>';

	// REFLECTION
	$qsRes = bs_llm_reflection($ctx);
	$qs = (!empty($qsRes['ok']) ? $qsRes['questions'] : []);
	$send('reflectie', ['items'=>$qs]);

    // adaugă și în corpul final:
    if (!empty($qs)) {
        $qs_html = '<section class="story-reflect"><h3>'.esc_html__('Reflective questions','bedtimestories').'</h3><ul>';
        foreach($qs as $q){ $qs_html .= '<li>'.esc_html($q).'</li>'; }
        $qs_html .= '</ul></section>';
        $final_html .= $qs_html;
    }

	// PUBLISH
    $pub = bs_story_publish_with_content($post_id, $final_html);
    if ( empty($pub['ok']) ) { $send('error',['message'=>$pub['error']??'Publish failed']); return; }

    // === META/ACF sync ===
    $title = get_the_title($post_id);

    // 1) story_title (text) & story_text (wysiwyg HTML complet)
    if ( function_exists('update_field') ) {
    update_field('story_title', $title, $post_id);
    update_field('story_text',  $final_html, $post_id);
    } else {
    update_post_meta($post_id, 'story_title', $title);
    update_post_meta($post_id, 'story_text',  $final_html);
    }

    // 2) child_interests (select) — din copil SAU payload (dacă ai trimis în generate)
    $child_id = (int) get_post_meta($post_id,'_bs_child_id',true);
    $interests = (array) get_post_meta($child_id,'child_interests',true);
    if ( empty($interests) ) {
    $raw = (string) get_post_meta($post_id,'_bs_interests',true);
    if ($raw) { $interests = array_map('trim', explode(',', $raw)); }
    }
    if ( function_exists('update_field') ) {
    update_field('child_interests', $interests, $post_id);
    } else {
    update_post_meta($post_id, 'child_interests', $interests);
    }

    // 3) moral (textarea)
    $moral = (string) get_post_meta($post_id,'_bs_moral',true);
    if ( function_exists('update_field') ) { update_field('moral', $moral, $post_id); }
    else { update_post_meta($post_id,'moral',$moral); }

    // 4) connected_user (user field)
    $uid = (int) get_post_field('post_author', $post_id);
    if ( function_exists('update_field') ) { update_field('connected_user', $uid, $post_id); }
    else { update_post_meta($post_id,'connected_user',$uid); }

    // 5) story_lang (text) — din meta
    $lang = (string) get_post_meta($post_id,'_bs_language',true) ?: get_user_meta($uid,'language',true);
    if ( function_exists('update_field') ) { update_field('story_lang', $lang, $post_id); }
    else { update_post_meta($post_id,'story_lang',$lang); }

    // 6) word_count (number)
    $wc = 0;
    if ($final_text) {
    // număr simplu de cuvinte (diacritice ok)
    $wc = preg_match_all('/\b[\p{L}\p{N}\'’-]+\b/u', strip_tags($final_text), $m);
    }
    if ( function_exists('update_field') ) { update_field('word_count', (int)$wc, $post_id); }
    else { update_post_meta($post_id,'word_count',(int)$wc); }

    // 7) connected_child (relationship)
    if ( function_exists('update_field') ) { update_field('connected_child', [$child_id], $post_id); }
    else { update_post_meta($post_id,'connected_child',$child_id); }

    // citește log-ul per etapă (salvat din openai.php)
    $usage_json = get_post_meta($post_id, '_bs_usage_log', true);
    $entries    = $usage_json ? json_decode($usage_json, true) : [];
    $tokens_in_total  = 0;
    $tokens_out_total = 0;
    $cost_total       = 0.0;

    if (is_array($entries) && $entries) {
    foreach ($entries as $e) {
        $tokens_in_total  += (int)($e['prompt_tokens'] ?? 0);
        $tokens_out_total += (int)($e['completion_tokens'] ?? 0);
        $cost_total       += (float)($e['cost'] ?? 0);
    }
    }

    // Dacă nu avem log (de ex. streaming fără usage), folosim acumulatoarele simple
    if (!$tokens_in_total && !$tokens_out_total) {
    $tokens_in_total  = (int) get_post_meta($post_id,'_bs_tokens_in', true);
    $tokens_out_total = (int) get_post_meta($post_id,'_bs_tokens_out',true);
    }

    // Fallback final: estimează din numărul de cuvinte (~1.3 tkn/word)
    $total_tokens = $tokens_in_total + $tokens_out_total;
    if (!$total_tokens && !empty($wc)) {
    $total_tokens = (int) round($wc * 1.3);
    }

    // Dacă nu avem cost descompus, calculează cu un preț generic (compat veche)
    if ($cost_total <= 0 && $total_tokens > 0) {
    $generic_price_per_1k = (float) get_option('bs_model_price_per_1k', 0.60);
    $cost_total = round(($total_tokens / 1000.0) * $generic_price_per_1k, 6);
    }

    // Persistă câmpurile ACF/meta
    if ( function_exists('update_field') ) {
    // update_field('model', $model, $post_id); // <- comentat, nu te mai interesează
    update_field('tokens', $total_tokens, $post_id);
    update_field('story_cost', (float) round($cost_total, 4), $post_id);
    } else {
    // update_post_meta($post_id,'model',$model); // <- comentat
    update_post_meta($post_id,'tokens',$total_tokens);
    update_post_meta($post_id,'story_cost',(float) round($cost_total, 4));
    }

    // === Build & persist cover prompt (both for compatibility)
    if (function_exists('bs_cover_prompt_from_story')) {
        // limbă: deja calculată mai sus în $lang sau citește din meta
        $lang_for_cover = (string) get_post_meta($post_id, '_bs_language', true);
        if (!$lang_for_cover) { $lang_for_cover = get_post_meta($post_id, 'language', true) ?: $lang; }

        $brief = bs_cover_prompt_from_story($post_id, $lang_for_cover);
        if (!empty($brief['prompt'])) {
            update_post_meta($post_id, 'cover_prompt',      $brief['prompt']); // cerința #3
            update_post_meta($post_id, '_bs_cover_prompt',  $brief['prompt']); // compat intern
        }
    }

	if ( function_exists('bs_consume_quota') ) { bs_consume_quota( get_current_user_id() ); }

	$send('done', ['final_url'=>$pub['link']]);
    if (!get_post_meta($post_id, 'cover_image', true)) {
        if (!wp_next_scheduled('bs_auto_generate_cover_for_story', [$post_id])) {
            wp_schedule_single_event(time()+1, 'bs_auto_generate_cover_for_story', [$post_id]);
        }
    }

	echo ": keep-alive\n\n"; @ob_flush(); @flush();
	exit;
}

/** PRINT **/
function bs_rest_print_estimate( WP_REST_Request $req ) {
	$pages        = absint( $req->get_param('pages') );
	$illustrations= absint( $req->get_param('illustrations') );
	$cover        = (bool) $req->get_param('cover');

	if ( ! $pages || ! $illustrations ) {
		return new WP_Error('invalid_params', 'Missing pages/illustrations', array('status'=>422));
	}
	return rest_ensure_response( bs_print_cost_estimate( $pages, $illustrations, $cover ) );
}

function bs_rest_print_order( WP_REST_Request $req ) {
	$user_id  = get_current_user_id();
	$story_id = absint( $req->get_param('story_id') );

	if ( ! $story_id ) {
		return new WP_Error('invalid_params', 'Missing story_id', array('status'=>422));
	}

	if ( function_exists('bs_get_user_plan') ) {
		if ( bs_get_user_plan($user_id) !== 'collector' ) {
			return new WP_Error('no_access', 'Print module requires Collector plan', array('status'=>403));
		}
	}

	$data = array(
		'illustrator'   => sanitize_text_field( $req->get_param('illustrator') ),
		'book_format'   => sanitize_text_field( $req->get_param('book_format') ),
		'pages'         => absint( $req->get_param('pages') ),
		'illustrations' => absint( $req->get_param('illustrations') ),
		'cover'         => (bool) $req->get_param('cover'),
		'estimate'      => (array) $req->get_param('estimate'),
		'status'        => sanitize_text_field( $req->get_param('status') ?: 'submitted' ),
	);

	$res = bs_print_create_order( $user_id, $story_id, $data );
	if ( isset($res['error']) ) {
		return new WP_Error('order_failed', $res['error'], array('status'=>400));
	}
	return rest_ensure_response( $res );
}



function bs_rest_cover_generate( WP_REST_Request $req ){
  $uid = get_current_user_id();
  if (!$uid) return new WP_Error('forbidden','Not logged in', ['status'=>401]);

  $p = $req->get_params();
  $post_id = (int) ($p['story_id'] ?? 0);
  if (!$post_id || get_post_type($post_id)!=='story') {
    return new WP_Error('bad_request','Invalid story_id', ['status'=>400]);
  }

  // securitate: userul trebuie să aibă drepturi pe acest story
  $author_id = (int) get_post_field('post_author', $post_id);
  if ($author_id !== $uid && !current_user_can('edit_post', $post_id)) {
    return new WP_Error('forbidden','Not your story', ['status'=>403]);
  }

  // limbă
  $lang = get_post_meta($post_id,'language',true);
  if (!$lang) {
    $lang = function_exists('get_user_meta') ? (get_user_meta($uid,'language',true) ?: 'ro') : 'ro';
  }

  // opțiuni layout
  $title_zone      = in_array(($p['title_zone'] ?? 'top'), ['top','bottom'], true) ? $p['title_zone'] : 'top';
  $byline_zone     = in_array(($p['byline_zone'] ?? 'bottom'), ['top','bottom'], true) ? $p['byline_zone'] : 'bottom';
  $title_pad_pct   = (int)($p['title_pad_pct'] ?? 22);
  $byline_pad_pct  = (int)($p['byline_pad_pct'] ?? 14);

  // 1) Construiește promptul (acum funcția are fallback și fără scene)
  $brief = bs_cover_prompt_from_story($post_id, $lang, [
    'title_zone'     => $title_zone,
    'byline_zone'    => $byline_zone,
    'title_pad_pct'  => $title_pad_pct,
    'byline_pad_pct' => $byline_pad_pct,
  ]);

  $prompt = (string)($brief['prompt'] ?? '');
  if ($prompt === '' || mb_strlen($prompt) < 120) {
    return new WP_Error('no_prompt','Could not build cover prompt', ['status'=>500]);
  }
  $prompt_hash = (string)($brief['prompt_hash'] ?? substr(sha1($prompt),0,16));
  $scenes_cnt  = (int)($brief['scenes_count'] ?? 0);

  // 2) DEDUPE (permite regenerate cu force=1)
  $force = (int)($p['force'] ?? 0) === 1;
  $last_hash = get_post_meta($post_id, '_bs_cover_prompt_hash_last', true) ?: '';
  if (!$force && $last_hash && $last_hash === $prompt_hash && get_post_meta($post_id, 'cover_image', true)) {
    return new WP_Error('up_to_date','Cover already generated for this prompt (add force=1 to regenerate).', ['status'=>409]);
  }

  // 3) Generate image
  $size    = preg_match('/^\d+x\d+$/', (string)($p['size'] ?? '')) ? $p['size'] : '1024x1536';
  $quality = in_array(($p['quality'] ?? 'high'), ['high','hd'], true) ? $p['quality'] : 'high';

  $gen = bs_openai_image_generate([
    'model'   => 'gpt-image-1',
    'prompt'  => $prompt,
    'size'    => $size,
    'quality' => $quality,
  ]);
  if (empty($gen['ok'])) {
    return new WP_Error('openai_error', $gen['error'] ?? 'Image generation failed', ['status'=>500]);
  }

  // 4) Save to media + attach
  if (!empty($gen['b64'])) {
    $save = bs_save_base64_image_to_media($gen['b64'], $post_id);
  } elseif (!empty($gen['url'])) {
    $save = bs_save_image_url_to_media($gen['url'], $post_id);
  } else {
    return new WP_Error('media_error', 'Missing image data', ['status'=>500]);
  }
  if (empty($save['ok'])) {
    return new WP_Error('media_error', $save['error'] ?? 'Save failed', ['status'=>500]);
  }

  set_post_thumbnail($post_id, (int)$save['id']);
  update_post_meta($post_id, 'cover_image',                      (string)$save['url']);
  update_post_meta($post_id, '_bs_cover_url',                    (string)$save['url']);
  update_post_meta($post_id, '_bs_cover_model',                  'gpt-image-1');
  update_post_meta($post_id, '_bs_cover_size',                   $size);
  update_post_meta($post_id, '_bs_cover_lang',                   $brief['language'] ?? $lang);
  update_post_meta($post_id, '_bs_cover_prompt',                 $prompt);
  update_post_meta($post_id, '_bs_cover_prompt_hash_last',       $prompt_hash);
  update_post_meta($post_id, '_bs_cover_scenes_count',           $scenes_cnt);
  update_post_meta($post_id, '_bs_cover_layout', [
    'title_zone'     => $title_zone,
    'title_pad_pct'  => max(8, min(30, $title_pad_pct)),
    'byline_zone'    => $byline_zone,
    'byline_pad_pct' => max(6, min(25, $byline_pad_pct)),
  ]);

  // text blocks (pentru overlay/print)
  if (function_exists('bs_cover_text_blocks')) {
    $blocks = bs_cover_text_blocks($post_id);
    update_post_meta($post_id, '_bs_cover_blocks', $blocks);
  } else {
    $blocks = null;
  }

  return [
    'ok'        => true,
    'cover_id'  => (int)$save['id'],
    'cover_url' => (string)$save['url'],
    'prompt'    => $prompt,
    'prompt_hash' => $prompt_hash,
    'layout'    => [
      'title_zone'     => $title_zone,
      'title_pad_pct'  => max(8, min(30, $title_pad_pct)),
      'byline_zone'    => $byline_zone,
      'byline_pad_pct' => max(6, min(25, $byline_pad_pct)),
    ],
    'blocks'    => $blocks,
    'variant'   => isset($p['variant']) ? (int)$p['variant'] : 0,
    'forced'    => $force ? 1 : 0,
  ];
}


if ( ! function_exists('bs_generate_cover_for_story') ) {
    /**
     * Generează coperta pentru o poveste și o atașează (featured image + meta).
     * Se bazează pe bs_cover_prompt_from_story() + bs_openai_image_generate().
     * Returnează ['ok'=>true, 'cover_id'=>..., 'cover_url'=>..., 'prompt'=>..., 'prompt_hash'=>...] sau ['error'=>...].
     */
    function bs_generate_cover_for_story( int $post_id, array $args = [] ) {
        $post = get_post($post_id);
        if ( ! $post || $post->post_type !== 'story' ) {
            return ['error' => 'invalid_story'];
        }

        $lang   = get_post_meta($post_id, 'language', true) ?: 'ro';
        $layout = get_post_meta($post_id, '_bs_cover_layout', true);
        if ( ! is_array($layout) ) $layout = [];

        // opțiuni layout + parametri runtime
        $title_zone     = $layout['title_zone']     ?? ($args['title_zone']     ?? 'top');
        $title_pad_pct  = $layout['title_pad_pct']  ?? ($args['title_pad_pct']  ?? 22);
        $byline_zone    = $layout['byline_zone']    ?? ($args['byline_zone']    ?? 'bottom');
        $byline_pad_pct = $layout['byline_pad_pct'] ?? ($args['byline_pad_pct'] ?? 14);

        $min_scenes = defined('BS_MIN_SCENES_FOR_COVER') ? (int)BS_MIN_SCENES_FOR_COVER : 1;

        // Verifică _bs_plan are scene
        $plan_json = get_post_meta($post_id, '_bs_plan', true);
        $plan_arr  = $plan_json ? json_decode($plan_json, true) : null;
        $scenes_cnt = (is_array($plan_arr) && !empty($plan_arr['scenes']) && is_array($plan_arr['scenes']))
            ? count($plan_arr['scenes'])
            : 0;

        if ( $scenes_cnt < $min_scenes ) {
            update_post_meta($post_id, '_bs_cover_autogen_error', 'prompt_not_ready');
            return ['error' => 'prompt_not_ready'];
        }

        // Construiește promptul
        $brief = bs_cover_prompt_from_story($post_id, $lang, [
            'title_zone'     => $title_zone,
            'byline_zone'    => $byline_zone,
            'title_pad_pct'  => $title_pad_pct,
            'byline_pad_pct' => $byline_pad_pct,
        ]);

        $prompt = (string)($brief['prompt'] ?? '');
        if ( mb_strlen($prompt) < 120 ) {
            update_post_meta($post_id, '_bs_cover_autogen_error', 'prompt_too_short');
            return ['error' => 'prompt_too_short'];
        }

        // Dedupe pe hash
        $prompt_hash = (string)($brief['prompt_hash'] ?? substr(sha1($prompt), 0, 16));
        $last_hash   = get_post_meta($post_id, '_bs_cover_prompt_hash_last', true) ?: '';
        $force       = !empty($args['force']);

        if (!$force && $last_hash && $last_hash === $prompt_hash && get_post_meta($post_id, 'cover_image', true) ) {
            return [
                'ok'        => true,
                'skipped'   => 'up_to_date',
                'cover_id'  => (int) get_post_thumbnail_id($post_id),
                'cover_url' => (string) get_post_meta($post_id, 'cover_image', true),
                'prompt'    => $prompt,
                'prompt_hash' => $prompt_hash,
            ];
        }

        // Generează imaginea
        $size    = preg_match('/^\d+x\d+$/', (string)($args['size'] ?? '')) ? $args['size'] : '1024x1536';
        $quality = in_array(($args['quality'] ?? 'high'), ['high','hd'], true) ? $args['quality'] : 'high';

        $gen = bs_openai_image_generate([
            'model'   => 'gpt-image-1',
            'prompt'  => $prompt,
            'size'    => $size,
            'quality' => $quality,
        ]);
        update_post_meta($post_id, '_bs_cover_prompt_hash_last', $prompt_hash);
        update_post_meta($post_id, '_bs_cover_scenes_count',     (int)$scenes_cnt);

        if ( empty($gen['ok']) ) {
            return ['error' => $gen['error'] ?? 'image_generation_failed'];
        }

        // Salvează în Media Library (prefer URL dacă e disponibil)
        if ( ! empty($gen['url']) ) {
            $save = bs_save_image_url_to_media($gen['url'], $post_id, 'Story cover');
        } elseif ( ! empty($gen['b64_json']) ) {
            $save = bs_save_base64_image_to_media($gen['b64_json'], $post_id, 'story-cover.png');
        } else {
            return ['error' => 'no_image_payload'];
        }

        if ( ! empty($save['error']) ) {
            return ['error' => $save['error']];
        }

        // Atașează și setează featured image
        update_post_meta($post_id, 'cover_image', $save['url']); // cerința ta
        if ( ! has_post_thumbnail($post_id) ) {
            set_post_thumbnail($post_id, (int)$save['id']);
        }
        update_post_meta($post_id, '_bs_cover_auto_done', 1);
        update_post_meta($post_id, '_bs_cover_generated_at', current_time('mysql'));

        return [
            'ok'         => true,
            'cover_id'   => (int)$save['id'],
            'cover_url'  => (string)$save['url'],
            'prompt'     => $prompt,
            'prompt_hash'=> $prompt_hash,
        ];
    }
}


add_action('bs_auto_generate_cover_for_story', function(int $post_id){
  $res = bs_generate_cover_for_story($post_id);
  if (!is_wp_error($res) && !empty($res['cover_url'])) {
    update_post_meta($post_id, 'cover_image', $res['cover_url']); // cerința #4
    if (!empty($res['cover_id']) && !has_post_thumbnail($post_id)) {
      set_post_thumbnail($post_id, (int)$res['cover_id']);
    }
  }
});