/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './templates/**/*.php',
    './includes/views/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        rt: {
          primary: 'var(--rt-mood-primary, #3b82f6)',
        },
      },
    },
  },
  plugins: [],
};
