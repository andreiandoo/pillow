<?php

?>

<style>
    :root { --sat: env(safe-area-inset-top); --sab: env(safe-area-inset-bottom); }
    html, body { height: 100%; }
    html {
        margin-top:0!important;
    }
    body.app-webview { overscroll-behavior: none; }
    .safe-top { padding-top: env(safe-area-inset-top); }
    .safe-bottom { padding-bottom: env(safe-area-inset-bottom); }
    .android-only { display: <?php echo $platform === 'android' ? 'block' : 'none'; ?>; }
    .ios-only     { display: <?php echo $platform === 'ios' ? 'block' : 'none'; ?>; }

    div#wpadminbar {
        display: none;
    }
    
    .da-ease { transition-timing-function: cubic-bezier(.22,.61,.36,1); }

    .da-content {
        transform: translate3d(0,0,0);
        transition-property: transform, box-shadow, background-color, border-radius;
        transition-duration: 350ms;
    }
    .da-content.da-open {
        transform: translate3d(-1rem,1rem,0);
    }

    .da-panel {
        transform: translate3d(100%,1rem,0);
        transition: transform 350ms;
    }
    .da-panel.da-open {
        transform: translate3d(0,0,0);
    }

    .da-logo {
        opacity: 1;
        transition: all ease-in-out 250ms;
        height:5rem;
    }
    .da-logo.da-open{
        opacity: 0;
    }

    .da-footer {
        transform: translate3d(0,0,0);
        transition-property: transform, box-shadow, background-color, border-radius;
        transition-duration: 520ms;
    }
    .da-footer.da-open {
        transform: translate3d(0,6rem,0);
    }

    .human {
        top:-0.75rem;
    }

    @media screen and (max-width: 782px) {
        html {
            margin-top:0!important;
        }
    }
</style>