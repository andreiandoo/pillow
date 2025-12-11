<?php
/**
 * Footer (App Mode) – Dreams Atlas
 * Include tab bar jos. Păstrează hook-urile tailpress ca să nu stricăm tema.
 */
defined('ABSPATH') || exit;

if (!function_exists('da_is_app_mode')) { function da_is_app_mode(){ return false; } }
if (!function_exists('da_app_platform')) { function da_app_platform(){ return 'web'; } }
$platform = da_app_platform();

$u = function($path){
  $url = home_url($path);
  // Adaugă ?app=1 sau &app=1
  return esc_url( add_query_arg('app','1',$url) );
};
?>

      </main>

      <?php do_action('tailpress_content_end'); ?>

    </div>
  </div>


  <?php do_action('tailpress_content_after'); ?>

  <!-- Bottom Tab Bar -->
  <nav class="fixed inset-x-0 bottom-0 z-40 da-footer da-ease safe-bottom bg-[#262c35] will-change-transform ease-in-out text-slate-400 shadow-[0_-25px_50px_-12px_rgba(0,0,0,0.25)] h-16 mx-4 mb-4 rounded-full" :class="open ? 'da-open' : ''">
    <div class="max-w-screen-md mx-auto" :class="open ? 'translate-y-24' : 'translate-y-0 transition-delay:80ms'">
      <ul class="grid grid-cols-5 text-sm text-center">
        <li>
          <a href="<?php echo $u('/account/my-dreams/?app=1'); ?>" class="relative flex items-center justify-center h-full p-2 text-slate-400">
            <div>
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 100 100" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-7 h-7"><g><g fill-rule="evenodd" clip-rule="evenodd"><path d="M50.058 2.5h-.096c-.096 0-.202 0-.307.02a3.022 3.022 0 0 0-2.684 3.057v6.067a3.03 3.03 0 1 0 6.058.134V5.577A3.027 3.027 0 0 0 50.058 2.5zM26.526 20.232c-.038-.028-.067-.057-.096-.086l-4.294-4.275a3.034 3.034 0 0 0-2.166-.93c-.106 0-.211 0-.316.02a3.028 3.028 0 0 0-2.694 3.335c.077.7.403 1.352.901 1.85l4.275 4.294a3.032 3.032 0 0 0 4.294.087 3.032 3.032 0 0 0 .096-4.295zm55.642-4.37a3.023 3.023 0 0 0-2.224-.901 3.052 3.052 0 0 0-2.08.91l-4.294 4.275a3.04 3.04 0 0 0-.087 4.294 3.032 3.032 0 0 0 4.295.096c.028-.029.057-.067.086-.096l4.275-4.294a3.029 3.029 0 0 0 .029-4.284zm-68.39 29.12H7.567a3.03 3.03 0 0 0-.134 6.057h6.201a3.032 3.032 0 0 0 3.106-2.962 3.036 3.036 0 0 0-2.962-3.096zm78.79 0h-6.202a3.03 3.03 0 0 0-.134 6.057h6.201a3.03 3.03 0 0 0 3.096-2.962 3.036 3.036 0 0 0-2.962-3.096zM26.516 71.588a3.045 3.045 0 0 0-2.263-.93h-.038a3.044 3.044 0 0 0-2.08.92l-4.275 4.295a3.034 3.034 0 0 0-.326 4.275 3.034 3.034 0 0 0 4.601 0l4.294-4.275a3.03 3.03 0 0 0 .087-4.285zm55.986 4.65a3.263 3.263 0 0 0-.364-.365l-4.275-4.294a3.025 3.025 0 0 0-2.166-.92 3.031 3.031 0 0 0-3.048 3.019c-.01.824.325 1.62.92 2.195l4.294 4.275a3.046 3.046 0 0 0 4.275.364 3.028 3.028 0 0 0 .364-4.275zM61.102 93.903a3.663 3.663 0 0 1-3.758 3.595H42.661a3.68 3.68 0 0 1-3.781-3.409 3.685 3.685 0 0 1 3.397-3.944c.012 0 .012-.011.012-.011.128 0 .244 0 .372.011h14.846a3.67 3.67 0 0 1 3.595 3.758zM50 20.73c-15.03 0-27.28 12.25-27.28 27.28 0 9.384 4.89 17.54 12.126 22.439v10.745a3.03 3.03 0 0 0 3.029 3.029h24.25a3.03 3.03 0 0 0 3.03-3.03V70.45C72.39 65.55 77.278 57.394 77.278 48.01c0-15.03-12.25-27.28-27.279-27.28zm-.01 18.193a9.047 9.047 0 0 0-9.086 9.097c0 1.677-1.352 3.038-3.03 3.038s-3.038-1.361-3.038-3.038c0-8.33 6.815-15.164 15.154-15.164a3.023 3.023 0 0 1 3.03 3.029 3.031 3.031 0 0 1-3.03 3.038z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></g></svg>
            </div>
          </a>
        </li>
        <li>
          <a href="<?php echo $u('/account/questions/?app=1'); ?>" class="relative flex items-center justify-center h-full p-2 text-slate-400">
            <div class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-10 h-10"><g><path d="M59.982 27.886c.271-5.021-2.605-9.829-7.16-11.961-3.473-1.626-7.423-1.629-10.839-.008a12.564 12.564 0 0 0-6.538 7.355l5.294 1.329a7.163 7.163 0 0 1 3.573-3.781c1.972-.937 4.175-.928 6.206.02 2.533 1.187 4.195 3.964 4.043 6.753-.203 3.765-2.921 6.074-5.523 6.692-4.069.969-7.205 3.989-8.184 7.881l-.064.258 5.265 1.322.065-.258c.481-1.921 2.082-3.424 4.176-3.922 5.485-1.306 9.378-6 9.687-11.68zM37.522 55.532l1.179-4.687 5.264 1.324-1.179 4.687zM16.925 6.947c-3.864-.074-7.442 1.542-9.897 4.415a12.559 12.559 0 0 0-2.969 9.383l5.375-.946a7.16 7.16 0 0 1 1.719-4.91c1.39-1.625 3.354-2.515 5.54-2.515h.135c2.797.05 5.447 1.907 6.446 4.516 1.35 3.521-.189 6.738-2.312 8.364-3.321 2.544-4.952 6.581-4.257 10.533l.047.262 5.347-.941-.047-.262c-.344-1.949.504-3.974 2.212-5.284 4.476-3.431 6.115-9.304 4.079-14.616-1.8-4.695-6.388-7.91-11.417-8zM18.24 44.602l5.347-.94.836 4.76-5.346.94z" fill="currentColor" opacity="1" data-original="#000000"></path></g></svg>
            </div>
          </a>
        </li>
        <li>
          <a href="<?php echo $u('/dream-interpretation/?app=1'); ?>" class="relative flex items-center justify-center bg-brand-gold text-[#0f0f14] w-20 h-20 -my-2 rounded-full">
            <div class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-10 h-10"><g><path d="M52.946 39.445a1 1 0 0 0-1.217.076c-3.445 3.012-7.896 4.671-12.533 4.671-10.54 0-19.114-8.575-19.114-19.114 0-7.493 4.425-14.326 11.273-17.407a1 1 0 0 0-.3-1.905c-.87-.097-1.77-.146-2.674-.146C13.835 5.619 2 17.453 2 32s11.835 26.381 26.382 26.381c11.238 0 21.265-7.145 24.951-17.78a1.002 1.002 0 0 0-.387-1.157z" fill="currentColor" opacity="1" data-original="#000000" class=""></path><path d="M31.861 18.844a.997.997 0 0 0-1.045-.376l-6.031 1.5a1 1 0 1 0 .483 1.94l3.688-.917-3.246 5.397a.998.998 0 0 0 1.098 1.486l5.979-1.487a1 1 0 1 0-.483-1.94l-3.636.904 3.246-5.397a.998.998 0 0 0-.053-1.11zM33.969 32.749a1 1 0 0 0 .819.75l9.327 1.434a1 1 0 0 0 .304-1.976l-6.941-1.067 8.814-6.465a1 1 0 0 0-.439-1.794l-9.408-1.447a1 1 0 1 0-.305 1.976l7.022 1.08-8.814 6.465a1 1 0 0 0-.38 1.044zM60.65 22.08l-9.21 3.435 6.19-13.555a.996.996 0 0 0-.178-1.097.998.998 0 0 0-1.081-.256l-11.573 4.316a1 1 0 1 0 .699 1.874l9.311-3.473-6.19 13.555a.996.996 0 0 0 .178 1.097.994.994 0 0 0 1.081.256l11.473-4.279a1 1 0 1 0-.699-1.874z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </div>
          </a>
        </li>
        <li>
          <a href="<?php echo $u('/account/settings/?app=1'); ?>" class="relative flex items-center justify-center h-full p-2 text-slate-400">
            <div>
              
            </div>
          </a>
        </li>
        <li>
          <a href="<?php echo $u('/account/settings/?app=1'); ?>" class="relative flex items-center justify-center h-full p-2 text-slate-400">
            <div>
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-7 h-7"><g><g fill="currentColor"><path d="M7.25 6a4.75 4.75 0 1 1 9.5 0 4.75 4.75 0 0 1-9.5 0zM5.418 14.9c1.775-.87 4.065-1.65 6.582-1.65s4.806.78 6.582 1.65c1.32.647 2.028 1.854 2.028 3.1s-.707 2.453-2.028 3.1c-1.776.87-4.065 1.65-6.582 1.65s-4.807-.78-6.582-1.65c-1.32-.647-2.028-1.854-2.028-3.1s.707-2.453 2.028-3.1z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></g></svg>
            </div>
          </a>
        </li>
      </ul>
    </div>
  </nav>

</div>

<?php wp_footer(); ?>

</body>
</html>
