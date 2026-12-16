/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './public_html/index.php',
    './public_html/index-zh.php',
    './public_html/blog.php',
    './public_html/blog_post.php',
    './public_html/404.php',
    './public_html/includes/**/*.php',
    './public_html/youth-grapplers.php',
    './public_html/youth-grapplers-zh.php',
    './public_html/junior-grapplers.php',
    './public_html/junior-grapplers-zh.php',
    './public_html/adult-grapplers.php',
    './public_html/adult-grapplers-zh.php',
    './public_html/faq-en.php',
    './public_html/faq-zh.php',
    './public_html/faq/**/*.php',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
