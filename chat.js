const widget = document.querySelector('.chat-widget');

if (widget) {
    const messages = widget.querySelector('.chat-messages');
    const status = widget.querySelector('.chat-status');
    const form = widget.querySelector('.chat-form');
    const input = form?.querySelector('textarea');
    const sendButton = form?.querySelector('button');
    const quickReplies = widget.querySelector('.chat-quick-replies');
    let lastId = 0;
    let lastDay = '';
    let updating = false;

    async function requestJson(url, options, fallbackMessage) {
        const response = await fetch(url, options);
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.error || fallbackMessage);
        }
        return data;
    }

    function appendMessage(message) {
        const dateTime = message.sent_at.replace(' ', 'T');
        const date = new Date(dateTime);
        const validDate = !Number.isNaN(date.getTime());
        const day = message.sent_at.slice(0, 10);
        const mine = String(message.sender_id) === widget.dataset.user;

        if (day !== lastDay) {
            const divider = document.createElement('div');
            divider.className = 'chat-day';
            divider.textContent = validDate
                ? date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })
                : day;
            messages.append(divider);
            lastDay = day;
        }

        const bubble = document.createElement('article');
        bubble.className = 'chat-bubble' + (mine ? ' mine' : '');

        const sender = document.createElement('small');
        sender.textContent = mine ? 'You' : message.sender_name;

        // Message text is rendered as text, so it cannot become executable HTML.
        const body = document.createElement('p');
        body.textContent = message.body;

        const time = document.createElement('time');
        time.dateTime = dateTime;
        time.title = message.sent_at;
        time.textContent = (validDate
            ? date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' })
            : message.sent_at) + (mine ? ' · Sent' : '');

        bubble.append(sender, body, time);
        messages.append(bubble);
        lastId = Number(message.message_id);
    }

    function updateConversationState(canSend) {
        if (form && !canSend) {
            sendButton.disabled = true;
            input.disabled = true;
            quickReplies?.setAttribute('hidden', '');
            status.textContent = 'This delivery conversation is now read-only.';
        } else {
            status.textContent = '';
        }
    }

    async function updateMessages() {
        if (updating || document.hidden) return;
        updating = true;

        try {
            const url = 'chat.php?order_id=' + widget.dataset.order + '&after=' + lastId;
            const data = await requestJson(url, { cache: 'no-store' }, 'Messages could not be loaded.');
            const stayAtBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 60;

            if (data.messages.length) {
                messages.querySelector('.chat-empty')?.remove();
                data.messages.forEach(appendMessage);
            }
            if (stayAtBottom) messages.scrollTop = messages.scrollHeight;
            updateConversationState(data.can_send);
        } catch (error) {
            status.textContent = error.message;
        } finally {
            updating = false;
        }
    }

    async function sendMessage(event) {
        event.preventDefault();
        if (sendButton.disabled || !input.value.trim()) return;
        sendButton.disabled = true;

        try {
            const data = await requestJson('chat.php', {
                method: 'POST',
                body: new FormData(form),
            }, 'Message could not be sent.');

            form.querySelector('[name="message_token"]').value = data.next_token;
            input.value = '';
            await updateMessages();
        } catch (error) {
            status.textContent = error.message;
        } finally {
            sendButton.disabled = input.disabled;
        }
    }

    form?.addEventListener('submit', sendMessage);
    widget.querySelectorAll('.quick-reply').forEach((button) => {
        button.addEventListener('click', () => {
            if (!input || input.disabled) return;
            input.value = button.dataset.message;
            input.focus();
        });
    });
    input?.addEventListener('keydown', (event) => {
        const desktop = window.matchMedia('(min-width: 700px)').matches;
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && desktop) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    updateMessages();
    const timer = setInterval(updateMessages, 5000);
    window.addEventListener('pagehide', () => clearInterval(timer), { once: true });
}
