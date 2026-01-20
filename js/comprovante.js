/**
 * COMPROVANTE DIGITAL - JS
 * Versão: 20.0 - Padronização
 */

document.addEventListener("DOMContentLoaded", () => {
    // Se quiser imprimir automaticamente ao abrir (comum em balcão)
    // Descomente a linha abaixo:
    // window.print();

    // Atalho de Teclado: ESC para fechar
    document.addEventListener('keydown', (e) => {
        if (e.key === "Escape") {
            window.close();
        }
    });
});