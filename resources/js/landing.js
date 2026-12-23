/** Home page: close the small-screen menu after a link is chosen. */
document.querySelectorAll('.menu a').forEach((link) => {
    link.addEventListener('click', () => link.closest('details').removeAttribute('open'));
});
