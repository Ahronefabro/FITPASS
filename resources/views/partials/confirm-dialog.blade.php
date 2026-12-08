{{--
    Asks before a form with data-confirm is sent, in place of the browser's plain pop-up.
    The form sets the wording:
      data-confirm          the question (required)
      data-confirm-title    heading, e.g. "DELETE STAFF?"
      data-confirm-button   label of the confirm button, e.g. "DELETE"
      data-confirm-icon     Material Symbols icon name
      data-confirm-tone     "green" for a positive action; red otherwise
--}}
<dialog id="confirm-dialog" class="logout confirm">
    <span class="logout-icon"><span class="material-symbols-outlined" data-confirm-icon>help</span></span>
    <h2 data-confirm-title>ARE YOU SURE?</h2>
    <p data-confirm-text></p>

    <div class="logout-actions">
        <button type="button" class="btn" data-close autofocus>CANCEL</button>
        <button type="button" class="btn danger" data-confirm-ok>
            <span class="material-symbols-outlined" data-confirm-ok-icon>help</span> <span data-confirm-ok-label>CONFIRM</span>
        </button>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('confirm-dialog');
        const ok = dialog.querySelector('[data-confirm-ok]');
        const part = name => dialog.querySelector(`[data-confirm-${name}]`);
        let pending = null;

        document.addEventListener('submit', e => {
            const form = e.target;
            if (!form.dataset.confirm) return;

            // Already confirmed in the dialog: let it through this once.
            if (form.dataset.confirmed) return delete form.dataset.confirmed;

            e.preventDefault();
            pending = { form, submitter: e.submitter };

            const { confirm: text, confirmTitle, confirmButton, confirmIcon, confirmTone } = form.dataset;
            const green = confirmTone === 'green';
            const icon = confirmIcon || 'help';

            part('title').textContent = confirmTitle || 'ARE YOU SURE?';
            part('text').textContent = text;
            part('icon').textContent = icon;
            part('ok-icon').textContent = icon;
            part('ok-label').textContent = confirmButton || 'CONFIRM';
            dialog.classList.toggle('green', green);
            ok.classList.toggle('danger', !green);
            ok.classList.toggle('primary', green);

            // Close the pencil menu the action came from.
            form.closest('details.menu')?.removeAttribute('open');
            dialog.showModal();
        });

        ok.addEventListener('click', () => {
            if (!pending) return;
            const { form, submitter } = pending;
            pending = null;
            dialog.close();
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        });

        dialog.addEventListener('close', () => { pending = null; });
    })();
</script>
