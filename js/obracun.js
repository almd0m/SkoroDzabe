// Obračun se pretvara u PDF štampom iz pregledača: u prozoru za štampu bira se "Sačuvaj kao PDF".
// Šta se štampa određuje @media print u css/admin.css.
const dugmeStampa = document.getElementById('dugmeStampa');

dugmeStampa.addEventListener('click', () => {
    window.print();
});
