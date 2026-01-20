/**
 * GESTÃO DE TAXAS - JS
 * Versão: 20.5 (Filtro Alfabético + Busca Combinada)
 */

const GestaoTaxas = (() => {
    "use strict";
    
    const API_URL = 'api/gestao_taxas.php'; 
    let searchTimeout = null;
    let letraAtiva = 'all'; // Estado do filtro de letra

    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    const el = {
        listaTaxas: document.getElementById('lista-taxas'),
        modalTaxa: document.getElementById('modal-taxa'),
        formTaxa: document.getElementById('form-taxa'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        modalLoading: document.getElementById('modal-loading'),
        filtroAlfabetico: document.getElementById('filtro-alfabetico'), // Container dos botões
        btnNovoBairro: document.getElementById('btn-novo-bairro'),
        btnFecharJanela: document.getElementById('btn-fechar-janela'),
        btnCloseModal: document.getElementById('btn-close-modal'),
        btnCancelModal: document.getElementById('btn-cancel-modal'),
        taxaId: document.getElementById('taxa-id'),
        nomeBairro: document.getElementById('nome-bairro'),
        valorTaxa: document.getElementById('valor-taxa'),
        statusTaxa: document.getElementById('status-taxa'),
        modalTitle: document.getElementById('modal-title')
    };

    const init = () => {
        setupListeners();
        setupEventDelegation();
        setupCurrencyMasks();
    };

    // --- Helpers ---
    const fetchAPI = async (formData) => {
        formData.append('csrf_token', AppData.csrfToken);
        try {
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            return await res.json();
        } catch (e) {
            console.error("Erro API:", e);
            return { sucesso: false, mensagem: "Erro de conexão." };
        }
    };

    const toggleModalLoading = (show) => {
        if(el.modalLoading) el.modalLoading.style.display = show ? 'flex' : 'none';
    };

    // --- MÁSCARA DE MOEDA ---
    const aplicarMascaraMoeda = (valor) => {
        valor = valor.replace(/\D/g, "");
        valor = (valor / 100).toFixed(2) + "";
        valor = valor.replace(".", ",");
        valor = valor.replace(/(\d)(?=(\d{3})+(?!\d))/g, "$1.");
        return valor;
    };

    const setupCurrencyMasks = () => {
        if (el.valorTaxa) {
            el.valorTaxa.addEventListener('input', (e) => {
                e.target.value = aplicarMascaraMoeda(e.target.value);
            });
        }
        // Nota: Os inputs inline já vêm formatados do PHP agora (number_format)
        // Apenas adicionamos o listener para digitação
    };

    const limparMascaraParaFloat = (valorFormatado) => {
        if (!valorFormatado) return 0;
        return valorFormatado.replace(/\./g, '').replace(',', '.');
    };

    // --- ATUALIZAÇÃO DOM ---
    const atualizarLinhaTabela = (id, dados) => {
        const row = document.querySelector(`tr[data-id="${id}"]`);
        if (!row) return;

        const cellNome = row.querySelector('.fw-bold');
        if (cellNome) cellNome.textContent = dados.nome;

        const inputPreco = row.querySelector('.input-price-inline');
        if (inputPreco) {
            inputPreco.value = parseFloat(dados.valor).toFixed(2).replace('.', ',');
        }

        const cellStatus = row.querySelector('.badge');
        if (cellStatus) {
            if (dados.ativo == '1') {
                cellStatus.className = 'badge badge-success';
                cellStatus.textContent = 'Ativo';
            } else {
                cellStatus.className = 'badge badge-danger';
                cellStatus.textContent = 'Inativo';
            }
        }

        const btnEdit = row.querySelector('.btn-edit');
        if (btnEdit) {
            const novoObjeto = {
                id: id,
                nome_bairro: dados.nome,
                valor_taxa: dados.valor,
                ativo: dados.ativo
            };
            btnEdit.dataset.payload = btoa(JSON.stringify(novoObjeto));
        }

        row.style.backgroundColor = '#e8f5e9';
        setTimeout(() => row.style.backgroundColor = '', 1000);
    };

    // --- AÇÕES ---
    const openModal = () => {
        el.formTaxa.reset();
        el.taxaId.value = '';
        el.valorTaxa.value = '0,00';
        el.modalTitle.textContent = 'Novo Bairro';
        el.modalTaxa.classList.add('active');
        setTimeout(() => el.nomeBairro.focus(), 100);
    };

    const closeModal = () => el.modalTaxa.classList.remove('active');

    const editarItem = (data, valorAtualDom = null) => {
        el.taxaId.value = data.id;
        el.nomeBairro.value = data.nome_bairro;
        
        if (valorAtualDom) {
            el.valorTaxa.value = valorAtualDom;
        } else {
            el.valorTaxa.value = parseFloat(data.valor_taxa).toFixed(2).replace('.', ',');
        }
        
        el.statusTaxa.value = data.ativo;
        el.modalTitle.textContent = 'Editar Bairro';
        el.modalTaxa.classList.add('active');
    };

    const excluirItem = async (id) => {
        const result = await Swal.fire({
            title: 'Tem certeza?',
            text: "Você não poderá reverter isso!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!',
            cancelButtonText: 'Cancelar'
        });

        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);

            const json = await fetchAPI(formData);
            
            if(json.sucesso) {
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) row.remove();
                Swal.fire('Excluído!', 'O bairro foi removido.', 'success');
            } else {
                Swal.fire('Erro', json.mensagem, 'error');
            }
        }
    };

    const atualizarPrecoInline = async (input) => {
        const id = input.dataset.id;
        const novoValor = limparMascaraParaFloat(input.value);

        const formData = new FormData();
        formData.append('action', 'atualizar_preco');
        formData.append('id', id);
        formData.append('valor', novoValor);

        input.style.opacity = '0.5';

        const json = await fetchAPI(formData);
        
        input.style.opacity = '1';
        
        if(json.sucesso) {
            input.style.borderColor = '#4caf50'; 
            setTimeout(() => input.style.borderColor = '#ddd', 1000);
            const Toast = Swal.mixin({
                toast: true, position: 'top-end', showConfirmButton: false, timer: 2000
            });
            Toast.fire({ icon: 'success', title: 'Preço atualizado' });
        } else {
            input.style.borderColor = '#f44336'; 
            Swal.fire('Erro', 'Falha ao atualizar preço.', 'error');
        }
    };

    // --- LÓGICA DE FILTRO COMBINADO (LETRA + BUSCA) ---
    const aplicarFiltros = () => {
        const termo = el.inputBusca.value.toLowerCase();
        
        // Mostra botão limpar se tiver busca
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termo.length > 0 ? 'block' : 'none';

        const rows = el.listaTaxas.querySelectorAll('tr');
        
        rows.forEach(row => {
            const nomeBairro = row.querySelector('.fw-bold').textContent.trim();
            const primeiraLetra = nomeBairro.charAt(0).toUpperCase(); // Pega a 1ª letra

            // 1. Verifica Filtro de Letra
            // Se for 'all', aceita tudo. Senão, compara a primeira letra.
            const matchLetra = (letraAtiva === 'all') || (primeiraLetra === letraAtiva);

            // 2. Verifica Busca Texto
            const matchBusca = (termo === '') || nomeBairro.toLowerCase().includes(termo);

            // Exibe apenas se passar nos DOIS filtros
            row.style.display = (matchLetra && matchBusca) ? '' : 'none';
        });
    };

    const selecionarLetra = (letra, btn) => {
        letraAtiva = letra;
        
        // Atualiza visual dos botões
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        // Scroll suave para o botão selecionado (UX Mobile)
        btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });

        aplicarFiltros();
    };

    // --- EVENT DELEGATION ---
    const setupEventDelegation = () => {
        // Cliques na Tabela
        el.listaTaxas.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;

            const action = btn.dataset.action;
            if (action === 'editar') {
                const tr = btn.closest('tr');
                const data = JSON.parse(atob(btn.dataset.payload));
                const inputAtual = tr.querySelector('.input-price-inline');
                const valorAtualDom = inputAtual ? inputAtual.value : null;
                editarItem(data, valorAtualDom);

            } else if (action === 'excluir') {
                excluirItem(btn.dataset.id);
            }
        });

        // Inputs Inline
        el.listaTaxas.addEventListener('change', (e) => {
            if (e.target.classList.contains('input-price-inline')) {
                atualizarPrecoInline(e.target);
            }
        });
        
        el.listaTaxas.addEventListener('input', (e) => {
            if (e.target.classList.contains('input-price-inline')) {
                e.target.value = aplicarMascaraMoeda(e.target.value);
            }
        });

        // Filtro Alfabético (Event Delegation)
        if (el.filtroAlfabetico) {
            el.filtroAlfabetico.addEventListener('click', (e) => {
                const btn = e.target.closest('.filter-btn');
                if (btn) {
                    selecionarLetra(btn.dataset.filter, btn);
                }
            });
        }
    };

    // --- LISTENERS ---
    const setupListeners = () => {
        if (el.inputBusca) {
            el.inputBusca.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(aplicarFiltros, 300); // Chama aplicarFiltros em vez de filtrar
            });
        }

        if (el.btnLimparBusca) {
            el.btnLimparBusca.addEventListener('click', () => {
                el.inputBusca.value = '';
                aplicarFiltros();
            });
        }

        if(el.btnNovoBairro) el.btnNovoBairro.addEventListener('click', openModal);
        if(el.btnFecharJanela) el.btnFecharJanela.addEventListener('click', () => window.close());

        if(el.btnCloseModal) el.btnCloseModal.addEventListener('click', closeModal);
        if(el.btnCancelModal) el.btnCancelModal.addEventListener('click', closeModal);

        if (el.formTaxa) {
            el.formTaxa.addEventListener('submit', async (e) => {
                e.preventDefault();
                toggleModalLoading(true);
                
                try {
                    const formData = new FormData(el.formTaxa);
                    const valorBruto = el.valorTaxa.value;
                    const valorFloat = limparMascaraParaFloat(valorBruto);
                    formData.set('valor_taxa', valorFloat);

                    const json = await fetchAPI(formData);
                    
                    if(json.sucesso) {
                        closeModal();
                        
                        const idEditado = el.taxaId.value;
                        if (idEditado) {
                            atualizarLinhaTabela(idEditado, {
                                nome: el.nomeBairro.value,
                                valor: valorFloat,
                                ativo: el.statusTaxa.value
                            });
                            const Toast = Swal.mixin({
                                toast: true, position: 'top-end', showConfirmButton: false, timer: 2000
                            });
                            Toast.fire({ icon: 'success', title: 'Bairro atualizado!' });
                        } else {
                            location.reload();
                        }
                    } else {
                        Swal.fire('Erro', json.mensagem, 'error');
                    }
                } catch (error) {
                    Swal.fire('Erro', 'Erro inesperado.', 'error');
                } finally {
                    toggleModalLoading(false);
                }
            });
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', GestaoTaxas.init);