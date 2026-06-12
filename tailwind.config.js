/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./app/View/Components/**/*.php",
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50: "#EBF2F9",
          100: "#C5D9EE",
          500: "#2C5F8A",
          700: "#1E3A5F",
          900: "#0F1E30",
        },
        surface: {
          DEFAULT: "#FFFFFF",
          muted: "#F8F9FA",
          subtle: "#F1F3F5",
          border: "#E8EAED",
        },
        ink: {
          DEFAULT: "#1A1A2E",
          muted: "#6B7280",
          faint: "#9CA3AF",
        },
        status: {
          active: "#16A34A",
          inactive: "#9CA3AF",
          warning: "#D97706",
          error: "#DC2626",
        },
      },
      fontFamily: {
        sans: ["Inter", "system-ui", "sans-serif"],
      },
    },
  },
  plugins: [],
};
