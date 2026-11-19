import './bootstrap';

// AI Chatbot: hanya dimuat di halaman yang punya elemen #chatbot (halaman Tanya AI)
if (document.getElementById('chatbot')) {
    import('./chatbot');
}
