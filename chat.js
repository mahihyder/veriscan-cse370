const widget = document.querySelector('.chat-widget');

if (widget) {
    const messages = widget.querySelector('.chat-messages');
    const status = widget.querySelector('.chat-status');
    const form = widget.querySelector('.chat-form');
    let lastId = 0;
    let updating = false;
    let lastDay = '';

    async function updateMessages() {
        if (updating || document.hidden) return;
        updating = true;
        try {
            const response = await fetch('chat.php?order_id=' + widget.dataset.order + '&after=' + lastId, { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Messages could not be loaded.');
            const stayAtBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 60;
            for (const message of data.messages) {
                widget.querySelector('.chat-empty')?.remove();
                const date = new Date(message.sent_at.replace(' ', 'T'));
                const validDate = !Number.isNaN(date.getTime());
                const day = message.sent_at.slice(0, 10);
                if (day !== lastDay) {
                    const divider = document.createElement('div');
                    divider.className = 'chat-day';
                    divider.textContent = validDate ? date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : day;
                    messages.append(divider);
                    lastDay = day;
                }
                const bubble = document.createElement('article');
                bubble.className = 'chat-bubble' + (String(message.sender_id) === widget.dataset.user ? ' mine' : '');
                const sender = document.createElement('small');
                const mine = String(message.sender_id) === widget.dataset.user;
                sender.textContent = mine ? 'You' : message.sender_name;
                const body = document.createElement('p');
                body.textContent = message.body;
                const time = document.createElement('time');
                time.dateTime = message.sent_at.replace(' ', 'T');
                time.title = message.sent_at;
                time.textContent = (validDate ? date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) : message.sent_at) + (mine ? ' · Sent' : '');
                bubble.append(sender, body, time);
                messages.append(bubble);
                lastId = Number(message.message_id);
            }
            if (stayAtBottom) messages.scrollTop = messages.scrollHeight;
            if (form && !data.can_send) {
                form.querySelector('button').disabled = true;
                form.querySelector('textarea').disabled = true;
                widget.querySelector('.chat-quick-replies')?.setAttribute('hidden', '');
                status.textContent = 'This delivery conversation is now read-only.';
            } else {
                status.textContent = '';
            }
        } catch (error) {
            status.textContent = error.message;
        } finally {
            updating = false;
        }
    }

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const input = form.querySelector('textarea');
        if (button.disabled || !input.value.trim()) return;
        button.disabled = true;
        try {
            const response = await fetch('chat.php', { method: 'POST', body: new FormData(form) });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Message could not be sent.');
            form.querySelector('[name="message_token"]').value = data.next_token;
            input.value = '';
            await updateMessages();
        } catch (error) {
            status.textContent = error.message;
        } finally {
            button.disabled = input.disabled;
        }
    });
    widget.querySelectorAll('.quick-reply').forEach((button) => {
        button.addEventListener('click', () => {
            const input = form?.querySelector('textarea');
            if (!input || input.disabled) return;
            input.value = button.dataset.message;
            input.focus();
        });
    });
    form?.querySelector('textarea').addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && window.matchMedia('(min-width: 700px)').matches) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    updateMessages();
    const timer = setInterval(updateMessages, 5000);
    window.addEventListener('pagehide', () => clearInterval(timer), { once: true });
}
