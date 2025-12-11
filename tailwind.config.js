const { icons } = require("lucide-react");
const theme = require("./theme.json");
const tailpress = require("@jeffreyvr/tailwindcss-tailpress");

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php",
    "./**/*.php",
    "./resources/css/*.css",
    "./resources/js/*.js",
    "./safelist.txt",
    "./node_modules/flowbite/**/*.js",
    "./src/**/*.{html,js}",
  ],
  safelist: [
    'font-soos', 'font-light', 'font-bold', 'font-seuss' // ca să fii sigur că nu le taie purge-ul
  ],
  theme: {
    container: {
      padding: {
        DEFAULT: "1rem",
        sm: "2rem",
        lg: "0rem",
      },
    },
    extend: {
      colors: {
        ...tailpress.colorMapper(
          tailpress.theme("settings.color.palette", theme)
        ),
        brand: {
          deepblue: "#0a1744",
          midblue: "#1a2d6b",
          blue: "#1EA4EA",
          navyblue: "#02114A",
          cyan: "#1EA4EA",
          cyanlight: "#5ff5ff",
          purpleaccent: "#6366f1",
        },
        home: {
          darkblue: "#0F085E",
          purple: "#2B17A6",
        },
        icons: {
          blue: "#0C75E1",
          yellow: "#EBB701",
          purple: "#6A53CC",
          green: "#25B32F",
          red: "#D11306",
        },
        
        // Fundaluri „noapte” elegante
        night: {
          950: "#0B0B10", // ecran principal (bg)
          900: "#0F0F14", // trepte intermediare
          800: "#14141A",
          700: "#1B1B22",
        },

        // Texturi neutre premium (în loc de white/xx)
        ink: {
          100: "#FAFAFB",
          200: "#F2F2F4",
          300: "#E9E9EF",
          400: "#D1D1DB",
          500: "#B6B6C3", // subtitluri, meta
          600: "#9DA0AE",
          700: "#7C7F8E",
          800: "#5C5F6E",
          900: "#3E4150",
        },

        // „Sticlă” (transparențe utile pentru carduri/chips)
        glass: {
          5:  "rgba(255,255,255,0.05)",
          8:  "rgba(255,255,255,0.08)",
          10: "rgba(255,255,255,0.10)",
          15: "rgba(255,255,255,0.15)",
          20: "rgba(255,255,255,0.20)",
          60: "rgba(255,255,255,0.60)", // text accent pe dark
        },

        // Borduri discrete pe dark
        borderc: {
          soft:  "rgba(255,255,255,0.10)",
          strong:"rgba(255,255,255,0.20)",
        },

        // Accent „mistic” – putem alinia cu Tailwind emerald,
        // dar creăm alias ca să nu legăm UI-ul de nume standard.
        accent: {
          300: "#6EE7B7",
          400: "#34D399",
          500: "#10B981", // butoane principale
          600: "#059669",
        },

        // Auriu subtil pentru highlights rare (badge-uri premium)
        aura: {
          400: "#F4D58D",
          500: "#E9C46A",
        },
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui'],
        display: ['Cinzel Decorative', 'serif'],
        soos: ['"DoctorSoos"', 'system-ui', 'sans-serif'],
        seuss: ['"Seuss"', 'system-ui', 'sans-serif'],
        fredoka: ['Fredoka', 'sans-serif'],
        quicksand: ['Quicksand', 'sans-serif'],
        nokora: ['Nokora', 'serif'],
        grinchmas: ['Grinchmas', 'sans-serif'],
      },
      fontSize: tailpress.fontSizeMapper(
        tailpress.theme("settings.typography.fontSizes", theme)
      ),
      fontSize: {
        xxs: "0.625rem",
        "3xs": "0.5rem",
      },
      gridTemplateColumns: {
        5: "repeat(5, minmax(0, 1fr))",
      },
      backgroundImage: {
        // Gradient global al paginilor de cont
        "dream-gradient": "linear-gradient(to bottom, #0B0B10, #0F0F14 40%, #000000)",
        "atlas-gradient": "linear-gradient(to bottom, #0B0E14, #121827 50%, #0B0E14)",
      },

      boxShadow: {
        // Umbra moale folosită pe carduri
        "dream-xl": "0 0 30px rgba(0,0,0,0.35)",
      },

      borderRadius: {
        "2xl": "1rem", // pentru butoane/carduri rotunjite
      },
      width: {
        14: "3.5rem",
        22: "5.5rem",
        30: "7.5rem",
        56: "14rem",
        5: "1.25rem",
      },
      height: {
        14: "3.5rem",
        22: "5.5rem",
        30: "7.5rem",
        56: "14rem",
        5: "1.25rem",
      },
      maxWidth: {
        "1/2": "50%",
        "1/3": "33.33%",
        "1/4": "25%",
        "1/5": "20%",
        "1/6": "16.666667%",
        "2/3": "66.66%",
      },
      minWidth: {
        "1/3": "33.33%",
      },
      padding: {
        0: "0",
        23: "5.75rem",
        26: "6.5rem",
        28: "7rem",
        30: "7.5rem",
        32: "8rem",
      },
      margin: {
        30: "7.5rem",
        26: "6.5rem",
        18: "4.5rem",
        12: "3rem",
        "-12": "-3rem",
        "-14": "-3.5rem",
        "-16": "-4rem",
        "-18": "-4.5rem",
        "-26": "-6.5rem",
        "-30": "-7.5rem",
        "-32": "-8rem",
        "-40": "-10rem",
      },
      rotate: {
        45: "45deg",
        90: "90deg",
        180: "180deg",
      },
      zIndex: {
        100: "100",
        60: "60",
        40: "40",
        20: "20",
        10: "10",
        5: "5",
      },
      flex: {
        2: "2 2 0%",
      },
      scale: {
        110: "1.1",
        115: "1.15",
        120: "1.2",
      },
      animation: {
        "fade-in": "fadeIn 1s ease-in-out",
        "fade-in-up": "fadeInUp 1s ease-in-out",
        "fade-in-left": "fadeInLeft 1s ease-in-out",
        "fade-in-right": "fadeInRight 1s ease-in-out",
        "slide-in-left": "slideInLeft 1s ease-in-out",
        "slide-in-right": "slideInRight 1s ease-in-out",
        "slide-in-up": "slideInUp 1s ease-in-out",
        "slide-in-down": "slideInDown 1s ease-in-out",
        "zoom-in": "zoomIn 1s ease-in-out",
      },
      scrollbar: {
        none : "none",
      },
      keyframes: {
        fadeIn: {
          "0%": { opacity: 0 },
          "100%": { opacity: 1 },
        },
        fadeInUp: {
          "0%": { opacity: 0, transform: "translateY(20px)" },
          "100%": { opacity: 1, transform: "translateY(0)" },
        },
        fadeInLeft: {
          "0%": { opacity: 0, transform: "translateX(-20px)" },
          "100%": { opacity: 1, transform: "translateX(0)" },
        },
        fadeInRight: {
          "0%": { opacity: 0, transform: "translateX(20px)" },
          "100%": { opacity: 1, transform: "translateX(0)" },
        },
        slideInLeft: {
          "0%": { transform: "translateX(-100%)", opacity: 0 },
          "100%": { transform: "translateX(0)", opacity: 1 },
        },
        slideInRight: {
          "0%": { transform: "translateX(100%)", opacity: 0 },
          "100%": { transform: "translateX(0)", opacity: 1 },
        },
        slideInUp: {
          "0%": { transform: "translateY(100%)", opacity: 0 },
          "100%": { transform: "translateY(0)", opacity: 1 },
        },
        slideInDown: {
          "0%": { transform: "translateY(-100%)", opacity: 0 },
          "100%": { transform: "translateY(0)", opacity: 1 },
        },
        zoomIn: {
          "0%": { transform: "scale(0)", opacity: 0 },
          "100%": { transform: "scale(1)", opacity: 1 },
        },
        pulseGlow: {
          '0%, 100%': { opacity: '0.2', transform: 'scale(1)' },
          '50%': { opacity: '0.8', transform: 'scale(1.05)' },
        },
        scan: {
          '0%': { transform: 'translateX(-100%)' },
          '100%': { transform: 'translateX(200%)' },
        },
      },
      animation: {
        pulseGlow: 'pulseGlow 3s ease-in-out infinite',
        scan: 'scan 3s linear infinite',
      },
    },
    screens: {
      superxs: { max: "406px" },
      xs:  '480px',   // Android comun
      mobile: { max: "768px" },      
      sm: "600px",
      md: "782px",
      lg: tailpress.theme("settings.layout.contentSize", theme),
      xl: tailpress.theme("settings.layout.wideSize", theme),
      "2xl": "1440px",
    },
  },
  plugins: [
    tailpress.tailwind,
    require("flowbite/plugin"),
    //require("tailwind-scrollbar")({ nocompatible: true }),
  ],
};
