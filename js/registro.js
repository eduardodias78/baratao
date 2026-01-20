/**
 * REGISTRO CONTROLLER - FINAL V45.0
 */

document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Referências
    const el = {
        form: document.getElementById('formRegistro'),
        btn: document.getElementById('btnRegistrar'),
        nome: document.getElementById('nome'),
        email: document.getElementById('email'),
        cpf: document.getElementById('cpf'),
        tel: document.getElementById('telefone'),
        nasc: document.getElementById('nascimento'),
        cep: document.getElementById('cep'),
        endereco: document.getElementById('endereco'),
        referencia: document.getElementById('referencia'),
        bairroSelect: document.getElementById('bairro'),
        taxa: document.getElementById('taxaInfo'),
        senha: document.getElementById('senha'),
        confirma: document.getElementById('confirma')
    };

    let bairroTomSelect = null;

    // --- FUNÇÕES AUXILIARES ---

    const formatMoney = (val) => {
        return parseFloat(val).toLocaleString('pt-BR', {style: 'currency', currency: 'BRL'});
    };

    const mostrarTaxa = (idBairro) => {
        if (!idBairro) {
            el.taxa.innerHTML = 'R$ 0,00';
            el.taxa.style.color = '#999';
            return;
        }

        let taxaValor = 0;

        if (bairroTomSelect && bairroTomSelect.options[idBairro]) {
            taxaValor = parseFloat(bairroTomSelect.options[idBairro].taxa || 0);
        } else {
            const opt = el.bairroSelect.querySelector(`option[value="${idBairro}"]`);
            if (opt) taxaValor = parseFloat(opt.dataset.taxa || 0);
        }

        if (taxaValor === 0) {
            el.taxa.innerHTML = 'A Combinar';
            el.taxa.style.color = '#e67e22';
        } else {
            el.taxa.innerHTML = formatMoney(taxaValor);
            el.taxa.style.color = '#27ae60';
        }
    };

    // --- CARREGAMENTO ---

    const loadBairros = async () => {
        try {
            const res = await fetch('api/bairros.php');
            const json = await res.json();
            
            el.bairroSelect.innerHTML = '<option value="" selected disabled>Selecione ou digite...</option>';
            
            if (json.sucesso && json.dados) {
                json.dados.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.bairro;
                    opt.dataset.taxa = b.taxa;
                    el.bairroSelect.appendChild(opt);
                });

                if (bairroTomSelect) bairroTomSelect.destroy();

                bairroTomSelect = new TomSelect("#bairro", {
                    create: false,
                    sortField: { field: "text", direction: "asc" },
                    placeholder: "Selecione o bairro...",
                    allowEmptyOption: true,
                    onChange: (value) => mostrarTaxa(value)
                });
            }
        } catch (e) {
            console.error("Erro ao carregar bairros:", e);
        }
    };

    // --- EVENTOS ---

    // 1. Busca CEP
    if (el.cep) {
        el.cep.addEventListener('blur', async (e) => {
            let cep = e.target.value.replace(/\D/g, '');
            
            if (cep.length === 8) {
                const placeholderOriginal = el.endereco.placeholder;
                el.endereco.placeholder = "Buscando endereço...";
                el.endereco.disabled = true;

                try {
                    const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
                    const data = await res.json();

                    if (!data.erro) {
                        el.endereco.value = data.logradouro;
                        el.endereco.disabled = false;
                        el.endereco.focus();

                        const resBairro = await fetch('api/check_bairro.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ bairro: data.bairro })
                        });

                        if (resBairro.ok) {
                            const jsonBairro = await resBairro.json();

                            if (jsonBairro.sucesso && bairroTomSelect) {
                                if (!bairroTomSelect.getOption(jsonBairro.id)) {
                                    bairroTomSelect.addOption({
                                        value: jsonBairro.id,
                                        text: jsonBairro.bairro,
                                        taxa: jsonBairro.taxa
                                    });
                                }
                                bairroTomSelect.setValue(jsonBairro.id);
                            }
                        }
                    } else {
                        Swal.fire('Erro', 'CEP não encontrado.', 'error');
                        el.endereco.disabled = false;
                        el.endereco.value = "";
                        el.endereco.placeholder = placeholderOriginal;
                    }
                } catch (err) {
                    console.error("Erro CEP:", err);
                    el.endereco.disabled = false;
                    el.endereco.placeholder = placeholderOriginal;
                }
            }
        });
    }

    // 2. Máscaras
    el.cep?.addEventListener('input', e => {
        let v = e.target.value.replace(/\D/g, "");
        v = v.replace(/^(\d{5})(\d)/, "$1-$2");
        e.target.value = v;
    });

    el.cpf?.addEventListener('input', e => {
        let v = e.target.value.replace(/\D/g, "");
        if (v.length > 11) v = v.slice(0, 11);
        v = v.replace(/(\d{3})(\d)/, "$1.$2");
        v = v.replace(/(\d{3})(\d)/, "$1.$2");
        v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
        e.target.value = v;
    });

    el.tel?.addEventListener('input', e => {
        let v = e.target.value.replace(/\D/g, "");
        v = v.replace(/^(\d{2})(\d)/g, "($1) $2");
        v = v.replace(/(\d)(\d{4})$/, "$1-$2");
        e.target.value = v;
    });

    // 3. OLHOS MÁGICOS (PARA TODOS OS CAMPOS DE SENHA)
    document.querySelectorAll('.toggle-pass').forEach(icon => {
        icon.addEventListener('click', (e) => {
            // Encontra o input que está no mesmo container (irmão anterior)
            const input = icon.parentElement.querySelector('input');
            if(input) {
                const type = input.type === 'password' ? 'text' : 'password';
                input.type = type;
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }
        });
    });

    // 4. Submit
    el.form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (el.cpf.value.length < 14) return Swal.fire('Atenção', 'CPF incompleto.', 'warning');
        if (el.senha.value.length < 6) return Swal.fire('Atenção', 'Senha muito curta (mín 6).', 'warning');
        if (el.senha.value !== el.confirma.value) return Swal.fire('Atenção', 'As senhas não conferem.', 'warning');
        if (!el.bairroSelect.value) return Swal.fire('Atenção', 'Selecione seu bairro.', 'warning');

        const originalBtn = el.btn.innerHTML;
        el.btn.disabled = true;
        el.btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Criando...';

        try {
            const formData = new FormData();
            formData.append('acao', 'registrar');
            formData.append('nome', el.nome.value);
            formData.append('email', el.email.value);
            formData.append('cpf', el.cpf.value);
            formData.append('telefone', el.tel.value);
            formData.append('endereco', el.endereco.value);
            formData.append('id_bairro', el.bairroSelect.value);
            formData.append('referencia', el.referencia.value);
            formData.append('data_nascimento', el.nasc.value);
            formData.append('senha', el.senha.value);
            formData.append('origem', 'registro_site');

            const res = await fetch('api/auth.php', { method: 'POST', body: formData });
            const json = await res.json();

            if (json.sucesso) {
                Swal.fire({
                    title: 'Sucesso!',
                    text: 'Conta criada! Redirecionando...',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => { window.location.href = 'login.php'; });
            } else {
                Swal.fire('Erro', json.mensagem, 'error');
                el.btn.disabled = false;
                el.btn.innerHTML = originalBtn;
            }
        } catch (err) {
            console.error(err);
            Swal.fire('Erro', 'Falha na conexão.', 'error');
            el.btn.disabled = false;
            el.btn.innerHTML = originalBtn;
        }
    });

    loadBairros();
});