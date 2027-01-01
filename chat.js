const widget = document.querySelector('.chat-widget');

if (widget) {
    const messages = widget.querySelector('.chat-messages');
    const status = widget.querySelector('.chat-status');
    const form = widget.querySelector('.chat-form');
    let lastId = 0;
    let updating = false;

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
                const bubble = document.createElement('article');
                bubble.className = 'chat-bubble' + (String(message.sender_id) === widget.dataset.user ? ' mine' : '');
                const sender = document.createElement('small');
                sender.textContent = message.sender_name + (message.sender_role === 'courier' ? ' · Courier' : '');
                const body = document.createElement('p');
                body.textContent = message.body;
                const time = document.createElement('time');
                time.textContent = message.sent_at;
                bubble.append(sender, body, time);
                messages.append(bubble);
                lastId = Number(message.message_id);
            }
            if (stayAtBottom) messages.scrollTop = messages.scrollHeight;
            if (form && !data.can_send) {
                form.querySelector('button').disabled = true;
                form.querySelector('textarea').disabled = true;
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
    updateMessages();
    const timer = setInterval(updateMessages, 5000);
    window.addEventListener('pagehide', () => clearInterval(timer), { once: true });
}
