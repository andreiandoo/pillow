<?php
/* Template Name: App – Login */
get_header('app'); ?>

<div class="max-w-screen-sm px-4 pt-6 pb-24 mx-auto">
  <h1 class="mb-4 text-xl font-semibold">Sign in</h1>

  <div class="p-4 space-y-4 border rounded-2xl border-white/10">
    <?php
      // dacă ai shortcodul/formularul de login al temei/pluginului:
      echo do_shortcode('[da_start]');
      // sau redai template-ul tău custom
    ?>
    <div class="text-sm text-slate-400">
      Don’t have an account?
      <a class="underline text-amber-300" href="<?php echo esc_url( add_query_arg('app','1', home_url('/app/register')) ); ?>">Create one</a>
    </div>
  </div>
</div>

<?php get_footer('app'); ?>
