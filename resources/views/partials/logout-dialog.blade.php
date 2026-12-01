{{-- Asks before signing out. Opened by the log out button in the top bar. --}}
<dialog id="logout-dialog" class="logout">
    <span class="logout-icon"><span class="material-symbols-outlined">logout</span></span>
    <h2>LOG OUT?</h2>
    <p>Are you sure you want to log out? You will need to sign in again to continue.</p>

    <div class="logout-who">
        <span class="avatar"><span class="material-symbols-outlined">person</span></span>
        <div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role }}</small></div>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="logout-actions">
        @csrf
        <button type="button" class="btn" data-close autofocus>CANCEL</button>
        <button class="btn danger" data-logout>
            <span class="material-symbols-outlined">logout</span> <span>LOG OUT</span>
        </button>
    </form>
</dialog>

<script>
    (() => {
        const form = document.querySelector('#logout-dialog form');

        // One tap is enough: show it is working and ignore repeat taps, which
        // would only send a second sign-out behind the first.
        form.addEventListener('submit', e => {
            const button = form.querySelector('[data-logout]');
            if (button.disabled) return e.preventDefault();
            button.disabled = true;
            button.lastElementChild.textContent = 'LOGGING OUT…';
            form.querySelector('[data-close]').disabled = true;
        });

        // Phones restore a page from memory when Back is pressed or the tab is
        // reopened. Ask the server again, so a signed-out session lands on the
        // sign-in page and a signed-in one gets a fresh token for its forms.
        window.addEventListener('pageshow', e => e.persisted && location.reload());
    })();
</script>
