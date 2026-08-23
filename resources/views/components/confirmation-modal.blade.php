<div class="app-confirmation-modal" data-confirmation-modal hidden>
    <div class="app-confirmation-modal__scrim" data-confirmation-cancel></div>
    <section class="app-confirmation-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="confirmation-modal-title" aria-describedby="confirmation-modal-message">
        <h2 id="confirmation-modal-title" data-confirmation-title>Confirm action</h2>
        <p data-confirmation-message>Are you sure you want to continue?</p>
        <div class="app-confirmation-modal__actions">
            <button type="button" class="btn btn-outline-secondary" data-confirmation-cancel>Cancel</button>
            <button type="button" class="btn btn-primary" data-confirmation-confirm>Confirm</button>
        </div>
    </section>
</div>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('form').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.confirmationConfirmed === 'true') {
                        return;
                    }

                    const source = event.submitter?.dataset.confirmationTitle
                        ? event.submitter.dataset
                        : form.dataset;
                    if (!source.confirmationTitle) {
                        return;
                    }

                    event.preventDefault();
                    const modal = document.querySelector('[data-confirmation-modal]');
                    if (!modal) {
                        return;
                    }

                    modal.querySelector('[data-confirmation-title]').textContent = source.confirmationTitle;
                    modal.querySelector('[data-confirmation-message]').textContent = source.confirmationMessage;
                    if (!form.id) {
                        form.id = `confirmation-form-${Date.now()}`;
                    }
                    modal.dataset.confirmationForm = form.id;
                    modal.hidden = false;
                    modal.querySelector('[data-confirmation-cancel]').focus();
                });
            });

            const confirmationModal = document.querySelector('[data-confirmation-modal]');
            confirmationModal?.querySelectorAll('[data-confirmation-cancel]').forEach((button) => {
                button.addEventListener('click', () => {
                    confirmationModal.hidden = true;
                    confirmationModal.dataset.confirmationForm = '';
                });
            });
            confirmationModal?.querySelector('[data-confirmation-confirm]')?.addEventListener('click', () => {
                const form = document.getElementById(confirmationModal.dataset.confirmationForm);
                if (!form) {
                    return;
                }

                form.dataset.confirmationConfirmed = 'true';
                confirmationModal.hidden = true;
                form.submit();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && confirmationModal && !confirmationModal.hidden) {
                    confirmationModal.querySelector('[data-confirmation-cancel]').click();
                }
            });
        </script>
    @endpush
@endonce
