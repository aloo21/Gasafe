// GASAFE Chatbot JS API Integration
document.addEventListener('DOMContentLoaded', function() {
    // زر الأيقونة العائم
    var fab = document.getElementById('gasbath-chatbot-fab');
    if (fab) {
        fab.addEventListener('click', function() {
            var box = document.getElementById('gasbath-chatbot-box');
            if (box) box.style.display = 'flex';
        });
    }
    // زر الإغلاق
    document.addEventListener('click', function(e) {
        if (e.target && e.target.id === 'gasbath-chatbot-close') {
            var box = document.getElementById('gasbath-chatbot-box');
            if (box) box.style.display = 'none';
        }
    });
    // إرسال الرسالة
    var form = document.getElementById('gasbath-chatbot-form');
    if (form) {
        form.onsubmit = async function(e) {
            e.preventDefault();
            var input = document.getElementById('gasbath-chatbot-input');
            var msg = input.value.trim();
            if (!msg) return;
            addMessage('user', msg);
            input.value = '';
            try {
                var res = await fetch('http://127.0.0.1:5000/api/chat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: msg })
                });
                var data = await res.json();
                addMessage('bot', data.reply || 'حدث خطأ في الرد');
            } catch {
                addMessage('bot', 'تعذر الاتصال بالخادم');
            }
        };
    }
    function addMessage(sender, text) {
        var chatBody = document.getElementById('gasbath-chatbot-body');
        if (!chatBody) return;
        var msgDiv = document.createElement('div');
        msgDiv.className = 'chatbot-msg ' + (sender === 'user' ? 'chatbot-msg-user' : 'chatbot-msg-bot');
        // أيقونة
        var avatar = document.createElement('div');
        avatar.className = 'chatbot-avatar';
        if (sender === 'user') {
            avatar.innerHTML = '<i class="fas fa-user"></i>';
        } else {
            avatar.innerHTML = '<i class="fas fa-robot"></i>';
        }
        // فقاعة الرسالة
        var bubble = document.createElement('div');
        bubble.className = 'chatbot-bubble';
        bubble.textContent = text;
        msgDiv.appendChild(avatar);
        msgDiv.appendChild(bubble);
        chatBody.appendChild(msgDiv);
        chatBody.scrollTop = chatBody.scrollHeight;
    }
});
