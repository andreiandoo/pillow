<?php

?>

<!-- Tailwind component: Scrolling text banner with icon (marquee) -->
<!--
How to use:
1) Paste the <style> @layer block into your global Tailwind CSS (e.g., resources/css/app.css or assets/css/tailwind.css).
2) Drop the <section> markup where you want the banner to appear.
3) Change the text, icon URL, and colors via utilities.
-->

<!-- 1) Utilities for animation (Tailwind @layer) -->
<style>
  @layer utilities {
    @keyframes tw-marquee {
      from { transform: translateX(0); }
      to   { transform: translateX(-50%); }
    }
    .animate-tw-marquee { animation: tw-marquee 17s linear infinite; }
  }
</style>

<!-- 2) Component markup -->
<section class="bg-[#ffca24] my-[30px] py-[15px] xl:my-[100px] xl:py-[20px]">
  <div class="overflow-hidden">
    <!-- Track: we duplicate the row twice inside so it loops seamlessly -->
    <div class="flex whitespace-nowrap animate-tw-marquee will-change-transform">

      <!-- ROW A -->
      <div class="flex items-center">
        <!-- item -->
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <!-- repeat as needed to make the row wider than viewport -->
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
      </div>

      <!-- ROW B (clone of ROW A for seamless loop) -->
      <div class="flex items-center" aria-hidden="true">
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
        <span class="inline-grid grid-flow-col auto-cols-max place-items-center pr-[5px]">
          <img class="w-6 h-6 rounded-[var(--g-radius-image,0px)] mx-[10px]" src="//ap-guzal.myshopify.com/cdn/shop/files/shining-fill.png?v=1740969369&width=240" alt="" loading="lazy" width="24" height="24">
          <span class="text-black text-[28px] leading-[26px] font-normal">Ready to find something special for your little one?</span>
        </span>
      </div>

    </div>
  </div>
</section>