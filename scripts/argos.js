/*
 * Argos: JavaScript apenas de apresentação.
 * Regra do projeto: nada de validação ou regra de funcionamento aqui. Tudo isso fica no PHP.
 * O sistema precisa funcionar igual com o JavaScript desligado.
 */

/* Fecha os modais (abertos via CSS :target) com Esc ou clique no fundo escuro. */
function fecharModais() {
    if (location.hash.indexOf("#modal-") === 0) {
        location.hash = "";
    }
}

document.addEventListener("keydown", function (evento) {
    if (evento.key === "Escape") {
        fecharModais();
    }
});

document.addEventListener("click", function (evento) {
    if (evento.target.classList.contains("modal-fundo")) {
        fecharModais();
    }
});

/* Tabelas responsivas: copia o título da coluna para data-label, usado pelo CSS no celular. */
document.addEventListener("DOMContentLoaded", function () {
    var tabelas = document.querySelectorAll("table");
    for (var t = 0; t < tabelas.length; t++) {
        var titulos = tabelas[t].querySelectorAll("thead th");
        if (titulos.length === 0) {
            titulos = tabelas[t].querySelectorAll("tr:first-child th");
        }
        var linhas = tabelas[t].querySelectorAll("tr");
        for (var l = 0; l < linhas.length; l++) {
            var celulas = linhas[l].querySelectorAll("td");
            for (var c = 0; c < celulas.length; c++) {
                if (!celulas[c].hasAttribute("data-label") && titulos[c]) {
                    celulas[c].setAttribute("data-label", titulos[c].textContent.trim());
                }
            }
        }
    }
});
