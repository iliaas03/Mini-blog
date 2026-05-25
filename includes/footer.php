</div><!-- /main-content -->

<footer class="site-footer">
    © 2026 Mon Blog Personnel &mdash; By Iliass Al Achouri
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
    if (document.getElementById('quill-editor')) {
        var quill = new Quill('#quill-editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    ['link', 'blockquote', 'code-block'],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['clean']
                ]
            }
        });

        // Pré-remplir l'éditeur si on est en mode édition
        var hiddenInput = document.getElementById('mon-editeur');
        if (hiddenInput && hiddenInput.value) {
            quill.clipboard.dangerouslyPasteHTML(hiddenInput.value);
        }

        // Synchroniser avec l'input caché avant l'envoi du formulaire
        var form = document.querySelector('form[method="POST"]');
        if (form) {
            form.addEventListener('submit', function () {
                hiddenInput.value = quill.root.innerHTML;
            });
        }
    }
</script>
</body>
</html>
