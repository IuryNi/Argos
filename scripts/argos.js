var formParaConfirmar = null;

function confirmar(form) {
    formParaConfirmar = form;
    document.getElementById("confirmacao-texto").textContent = form.getAttribute("data-mensagem");
    document.getElementById("modal-confirmacao").classList.add("aberto");
    return false;
}

function fecharConfirmacao() {
    formParaConfirmar = null;
    document.getElementById("modal-confirmacao").classList.remove("aberto");
}

function confirmarSim() {
    if (formParaConfirmar !== null) {
        formParaConfirmar.submit();
    }
}

function fecharModais() {
    fecharConfirmacao();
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

function previaImagem(input) {
    var aviso = document.getElementById("aviso-imagem");
    var previa = document.getElementById("previa-imagem");
    var remover = document.getElementById("remover-imagem");

    aviso.textContent = "";
    previa.hidden = true;
    remover.hidden = true;

    if (input.files.length === 0) {
        return;
    }

    var arquivo = input.files[0];
    var tipos = ["image/jpeg", "image/png", "image/webp"];

    if (tipos.indexOf(arquivo.type) === -1) {
        aviso.textContent = "Formato não aceito. Use uma imagem JPG, PNG ou WEBP.";
        input.value = "";
        return;
    }

    if (arquivo.size > 2 * 1024 * 1024) {
        var tamanho = (arquivo.size / 1024 / 1024).toFixed(1).replace(".", ",");
        aviso.textContent = "A imagem tem " + tamanho + " MB. O limite é 2 MB.";
        input.value = "";
        return;
    }

    previa.src = URL.createObjectURL(arquivo);
    previa.hidden = false;
    remover.hidden = false;
}

function removerImagem() {
    var input = document.getElementById("file_imagem");
    input.value = "";
    previaImagem(input);
}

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

function alternarMenu(botao) {
    var cabecalho = document.querySelector(".cabecalho");
    var aberto = cabecalho.classList.toggle("menu-aberto");
    botao.setAttribute("aria-expanded", aberto ? "true" : "false");
    botao.innerHTML = aberto ? "&times;" : "&#9776;";
}
