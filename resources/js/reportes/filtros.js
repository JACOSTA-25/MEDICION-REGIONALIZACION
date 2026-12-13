document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    document.querySelectorAll('[data-report-shell]').forEach((shell) => {
        const form = shell.querySelector('[data-report-filter-form]');
        const typeSelect = shell.querySelector('[data-report-type-select]');
        const sedeSelect = shell.querySelector('[data-sede-select]');
        const processSelect = shell.querySelector('[data-process-select]');
        const dependencySelect = shell.querySelector('[data-dependency-select]');
        const servicesShell = shell.querySelector('[data-services-shell]');
        const servicesList = servicesShell?.querySelector('[data-service-checkbox-list]');
        const serviceFilterProcessId = form?.dataset.serviceFilterProcessId ?? '';
        const pdfButton = shell.querySelector('[data-report-pdf-button]');
        const conclusionShell = document.querySelector('[data-report-conclusion-shell]');
        const conclusionTextarea = conclusionShell?.querySelector('[data-report-conclusion-textarea]');
        const concludeButton = conclusionShell?.querySelector('[data-report-conclude-button]');
        const conclusionStatus = conclusionShell?.querySelector('[data-report-conclusion-status]');
        const canGenerateConclusion = conclusionShell?.dataset.canGenerateConclusion === '1';

        if (!form) {
            return;
        }

        let confirmedConclusion = '';
        let lastGeneratedConclusion = '';
        let isGeneratingConclusion = false;

        const setConclusionStatus = (message, state = '') => {
            if (!conclusionStatus) {
                return;
            }

            conclusionStatus.textContent = message;

            if (state) {
                conclusionStatus.dataset.state = state;
                return;
            }

            delete conclusionStatus.dataset.state;
        };

        const setPdfButtonEnabled = (enabled) => {
            if (!pdfButton) {
                return;
            }

            pdfButton.disabled = !enabled;
            pdfButton.setAttribute('aria-disabled', enabled ? 'false' : 'true');

            const pdfNote = document.querySelector('[data-report-pdf-note]');

            if (pdfNote) {
                pdfNote.textContent = enabled
                    ? 'Conclusion confirmada. Ya puedes descargar el PDF.'
                    : 'Genera y confirma la conclusion para habilitar la descarga del PDF.';
            }
        };

        // Tras confirmar la conclusion, lleva al usuario de vuelta al boton de descarga.
        const scrollToPdfButton = () => {
            if (!pdfButton || pdfButton.disabled) {
                return;
            }

            window.setTimeout(() => {
                pdfButton.scrollIntoView({ behavior: 'smooth', block: 'center' });
                pdfButton.classList.remove('is-ready');
                void pdfButton.offsetWidth;
                pdfButton.classList.add('is-ready');
                pdfButton.focus({ preventScroll: true });
                window.setTimeout(() => pdfButton.classList.remove('is-ready'), 2600);
            }, 450);
        };

        const createPlaceholder = (label) => {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = label;

            return option;
        };

        const parseSelectedServiceIds = () => {
            if (!servicesShell) {
                return [];
            }

            try {
                const parsed = JSON.parse(servicesShell.dataset.selectedServices ?? '[]');

                return Array.isArray(parsed)
                    ? parsed.map((value) => String(value))
                    : [];
            } catch (error) {
                console.error(error);
                return [];
            }
        };

        const currentReportType = () => typeSelect?.value ?? 'individual';

        const serviceSelectionEnabled = () => {
            if (!servicesShell || serviceFilterProcessId === '') {
                return false;
            }

            if (typeSelect && currentReportType() !== 'individual') {
                return false;
            }

            if (!processSelect) {
                return true;
            }

            return String(processSelect.value) === serviceFilterProcessId;
        };

        const toggleFieldsForType = (type) => {
            shell.querySelectorAll('[data-show-for]').forEach((field) => {
                const applies = field.dataset.showFor.split(/\s+/).includes(type);
                field.hidden = !applies;

                field.querySelectorAll('[data-toggle-disabled]').forEach((control) => {
                    control.disabled = !applies;
                });
            });
        };

        const resetServicesList = (message) => {
            if (!servicesList) {
                return;
            }

            servicesList.innerHTML = '';

            const emptyState = document.createElement('p');
            emptyState.className = 'col-span-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500';
            emptyState.textContent = message;
            servicesList.append(emptyState);
        };

        const syncServicesVisibility = () => {
            if (!servicesShell) {
                return;
            }

            const enabled = serviceSelectionEnabled();
            servicesShell.hidden = !enabled;
            servicesShell.setAttribute('aria-hidden', enabled ? 'false' : 'true');

            servicesShell.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
                checkbox.disabled = !enabled;
            });

            if (!enabled) {
                servicesShell.dataset.selectedServices = '[]';
                resetServicesList('Selecciona una dependencia para listar sus servicios.');
            }
        };

        const renderServices = (services, selectedServiceIds = []) => {
            if (!servicesList) {
                return;
            }

            servicesList.innerHTML = '';

            if (!Array.isArray(services) || services.length === 0) {
                resetServicesList('La dependencia seleccionada no tiene servicios configurados.');
                return;
            }

            const normalizedSelections = selectedServiceIds.length > 0
                ? selectedServiceIds
                : services.length === 1
                    ? [String(services[0].id)]
                    : [];

            services.forEach((service) => {
                const option = document.createElement('label');
                option.className = 'ms-service-choice';

                const input = document.createElement('input');
                input.type = 'checkbox';
                input.name = 'id_servicios[]';
                input.value = String(service.id);
                input.checked = normalizedSelections.includes(String(service.id));

                const copy = document.createElement('span');
                copy.className = 'ms-service-choice-copy';
                copy.textContent = service.nombre;

                option.append(input, copy);
                servicesList.append(option);
            });
        };

        const resetDependencySelect = (disabled = true) => {
            dependencySelect.innerHTML = '';
            dependencySelect.append(createPlaceholder('Seleccione una dependencia'));
            dependencySelect.disabled = disabled;
        };

        const loadServices = async () => {
            if (!dependencySelect || !servicesList) {
                return;
            }

            if (!serviceSelectionEnabled()) {
                syncServicesVisibility();
                return;
            }

            if (!dependencySelect.value) {
                resetServicesList('Selecciona una dependencia para listar sus servicios.');
                return;
            }

            resetServicesList('Cargando servicios...');

            try {
                const endpoint = form.dataset.serviciosEndpoint;
                const response = await fetch(
                    `${endpoint}?id_dependencia=${encodeURIComponent(dependencySelect.value)}`,
                    {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    },
                );

                if (!response.ok) {
                    throw new Error(`Services request failed with status ${response.status}`);
                }

                const services = await response.json();
                const selectedServiceIds = parseSelectedServiceIds();
                renderServices(services, selectedServiceIds);
                servicesShell.dataset.selectedServices = '[]';
            } catch (error) {
                console.error(error);
                resetServicesList('No fue posible cargar los servicios de la dependencia.');
            }
        };

        const loadDependencies = async () => {
            if (!processSelect.value) {
                resetDependencySelect();
                syncServicesVisibility();
                return;
            }

            resetDependencySelect();
            syncServicesVisibility();

            try {
                const endpoint = form.dataset.dependenciasEndpoint;
                const sedeParam = sedeSelect?.value
                    ? `&id_sede=${encodeURIComponent(sedeSelect.value)}`
                    : '';
                const response = await fetch(
                    `${endpoint}?id_proceso=${encodeURIComponent(processSelect.value)}${sedeParam}&include_inactive=1`,
                    {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    },
                );

                if (!response.ok) {
                    throw new Error(`Dependency request failed with status ${response.status}`);
                }

                const dependencies = await response.json();
                const selectedDependencyId = dependencySelect.dataset.selected;

                resetDependencySelect(dependencies.length === 0);

                dependencies.forEach((dependency) => {
                    const option = document.createElement('option');
                    option.value = String(dependency.id);
                    option.textContent = dependency.nombre;

                    if (selectedDependencyId && selectedDependencyId === String(dependency.id)) {
                        option.selected = true;
                    }

                    dependencySelect.append(option);
                });

                dependencySelect.dataset.selected = '';
            } catch (error) {
                console.error(error);
                resetDependencySelect();
                if (serviceSelectionEnabled()) {
                    resetServicesList('No fue posible cargar los servicios de la dependencia.');
                }
            }
        };

        const buildFormPayload = () => {
            const payload = {};

            for (const [key, value] of new FormData(form).entries()) {
                const normalizedKey = key.endsWith('[]') ? key.slice(0, -2) : key;

                if (Object.prototype.hasOwnProperty.call(payload, normalizedKey)) {
                    const currentValue = payload[normalizedKey];
                    payload[normalizedKey] = Array.isArray(currentValue)
                        ? [...currentValue, value]
                        : [currentValue, value];
                    continue;
                }

                payload[normalizedKey] = key.endsWith('[]') ? [value] : value;
            }

            return payload;
        };

        const requestConclusion = async () => {
            if (!conclusionShell || !conclusionTextarea || !concludeButton) {
                return;
            }

            if (!canGenerateConclusion) {
                setConclusionStatus('No hay observaciones para generar la conclusion con IA. Escribe la conclusion manualmente y oprime Concluir para habilitar el PDF.', 'error');
                return;
            }

            if (isGeneratingConclusion) {
                return;
            }

            const endpoint = conclusionShell.dataset.conclusionUrl;

            if (!endpoint) {
                setConclusionStatus('No se encontro la ruta para generar la conclusion.', 'error');
                return;
            }

            isGeneratingConclusion = true;
            concludeButton.disabled = true;
            setConclusionStatus('Generando conclusion con IA...', 'loading');

            try {
                const payload = buildFormPayload();
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(data.message ?? 'No fue posible generar la conclusion.');
                }

                const conclusion = String(data.conclusion ?? '').trim();

                if (!conclusion) {
                    throw new Error('La IA no devolvio una conclusion utilizable.');
                }

                lastGeneratedConclusion = conclusion;
                confirmedConclusion = conclusion;
                conclusionTextarea.value = conclusion;
                setPdfButtonEnabled(true);
                setConclusionStatus('Conclusion generada y confirmada. Ya puedes descargar el PDF o editar el texto y volver a oprimir Concluir.', 'success');
                scrollToPdfButton();
            } catch (error) {
                setPdfButtonEnabled(false);
                const message = error instanceof Error ? error.message : 'No fue posible generar la conclusion.';
                setConclusionStatus(`${message} Si lo necesitas, puedes escribir la conclusion manualmente en el cuadro y oprimir Concluir para habilitar el PDF.`, 'error');
            } finally {
                isGeneratingConclusion = false;
                concludeButton.disabled = false;
            }
        };

        if (processSelect && dependencySelect) {
            processSelect.addEventListener('change', async () => {
                dependencySelect.dataset.selected = '';
                if (servicesShell) {
                    servicesShell.dataset.selectedServices = '[]';
                }
                await loadDependencies();

                if (serviceSelectionEnabled() && dependencySelect.value) {
                    await loadServices();
                }
            });
        }

        const applyReportType = ({ cascade = false } = {}) => {
            const type = currentReportType();
            toggleFieldsForType(type);
            syncServicesVisibility();

            if (cascade && type === 'individual' && processSelect?.value) {
                loadDependencies()
                    .then(() => {
                        if (serviceSelectionEnabled() && dependencySelect?.value) {
                            return loadServices();
                        }

                        return undefined;
                    })
                    .catch((error) => console.error(error));
            }
        };

        const resetGeneratedReportState = () => {
            confirmedConclusion = '';
            lastGeneratedConclusion = '';
            setPdfButtonEnabled(false);

            if (conclusionTextarea) {
                conclusionTextarea.value = '';
            }

            setConclusionStatus(
                canGenerateConclusion
                    ? 'Genera la conclusion y confirmala para habilitar el PDF.'
                    : 'Escribe y confirma la conclusion para habilitar el PDF.',
            );

            const summaryText = document.querySelector('[data-report-summary-text]');
            if (summaryText) {
                summaryText.textContent = 'Selecciona un trimestre y genera el consolidado de satisfaccion.';
            }

            const summaryBody = document.querySelector('[data-report-summary-body]');
            if (summaryBody) {
                summaryBody.innerHTML = '<div class="ms-inline-alert ms-inline-alert-soft">Genera el reporte para ver estadisticas consolidadas y exportar el PDF.</div>';
            }

            const reportResults = document.querySelector('[data-report-results]');
            if (reportResults) {
                reportResults.remove();
            }
        };

        if (typeSelect) {
            applyReportType();

            typeSelect.addEventListener('change', () => {
                resetGeneratedReportState();
                applyReportType({ cascade: true });
            });
        }

        if (sedeSelect) {
            sedeSelect.addEventListener('change', () => {
                form.submit();
            });
        }

        if (dependencySelect && servicesList) {
            dependencySelect.addEventListener('change', async () => {
                if (servicesShell) {
                    servicesShell.dataset.selectedServices = '[]';
                }

                await loadServices();
            });

            syncServicesVisibility();

            if (dependencySelect.value && serviceSelectionEnabled()) {
                loadServices().catch((error) => {
                    console.error(error);
                });
            }
        }

        if (conclusionTextarea && concludeButton) {
            conclusionTextarea.addEventListener('input', () => {
                const nextValue = conclusionTextarea.value.trim();

                if (nextValue === confirmedConclusion) {
                    if (confirmedConclusion !== '') {
                        setPdfButtonEnabled(true);
                        setConclusionStatus('La conclusion confirmada sigue lista para el PDF.', 'success');
                    }

                    return;
                }

                setPdfButtonEnabled(false);

                if (nextValue === '') {
                    setConclusionStatus(
                        canGenerateConclusion
                            ? 'El textarea esta vacio. Oprime Concluir para volver a generar la conclusion con IA.'
                            : 'El textarea esta vacio. Escribe la conclusion y oprime Concluir para habilitar el PDF.',
                        '',
                    );
                    return;
                }

                setConclusionStatus('Hay cambios pendientes. Oprime Concluir para confirmar esta version y habilitar el PDF.', '');
            });

            concludeButton.addEventListener('click', async () => {
                const currentValue = conclusionTextarea.value.trim();

                if (currentValue !== '' && currentValue !== confirmedConclusion) {
                    confirmedConclusion = currentValue;
                    setPdfButtonEnabled(true);
                    setConclusionStatus('Conclusion confirmada. El PDF se descargara con esta version editada.', 'success');
                    scrollToPdfButton();
                    return;
                }

                if (currentValue !== '' && currentValue === confirmedConclusion) {
                    setPdfButtonEnabled(true);
                    setConclusionStatus('La conclusion ya esta confirmada para el PDF.', 'success');
                    scrollToPdfButton();
                    return;
                }

                await requestConclusion();
            });
        }

        if (pdfButton) {
            pdfButton.addEventListener('click', () => {
                if (pdfButton.disabled || !confirmedConclusion) {
                    return;
                }

                const pdfUrl = pdfButton.dataset.pdfUrl;

                if (!pdfUrl) {
                    return;
                }

                const target = new URL(pdfUrl, window.location.origin);
                target.searchParams.set('generated_conclusion', confirmedConclusion);
                window.location.assign(target.toString());
            });
        }

        if (conclusionShell) {
            const conclusionDetails = conclusionShell.closest('details');

            if (conclusionDetails) {
                conclusionDetails.open = true;
            }

            window.requestAnimationFrame(() => {
                conclusionShell.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        }
    });
});
