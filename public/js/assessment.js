(function () {
    const cfg = window.assessmentConfig;
    if (!cfg) return;

    const toast = document.getElementById('toast');
    const showToast = (message) => {
        if (!toast) return;
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(window.__toastTimer);
        window.__toastTimer = setTimeout(() => toast.hidden = true, 2500);
    };

    const postJson = async (url, payload) => {
        if (!url) throw new Error('This role has view and print access only.');

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
            },
            body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'Save failed.');
        return data;
    };

    const canEditScores = cfg.canEditScores !== false;
    let lockState = cfg.initialLockState || {};

    const stateFor = (sem) => lockState?.[String(sem)] || lockState?.[sem] || {};
    const isEditable = (sem) => Boolean(stateFor(sem).manual_edit_enabled || stateFor(sem).editable);
    const hasSavedDuration = (sem) => {
        const state = stateFor(sem);
        return Boolean(state.duration_saved || (state.start_date && state.end_date));
    };
    const canAnswerSem = (sem) => canEditScores && isEditable(sem) && hasSavedDuration(sem);

    const hydrateLockState = (newState) => {
        if (!newState) return;
        lockState = newState;
        cfg.initialLockState = newState;
    };

    const setSubmitButtonsDisabled = (sem, disabled) => {
        document.querySelectorAll(`[data-submit-sem="${sem}"]`).forEach(button => {
            button.disabled = disabled;
        });
        const submitAllButton = document.getElementById('submitAllAssessmentBtn');
        if (submitAllButton) {
            const anyReady = [1, 2, 3, 4].some(item => canAnswerSem(item));
            submitAllButton.disabled = !anyReady;
        }
    };

    const applyLockState = () => {
        for (let sem = 1; sem <= 4; sem++) {
            const editable = canEditScores && isEditable(sem);
            const answerReady = canAnswerSem(sem);
            const durationSaved = hasSavedDuration(sem);
            const card = document.querySelector(`[data-sem-card="${sem}"]`);
            const badge = document.querySelector(`[data-lock-badge="${sem}"]`);
            const answerButtons = document.querySelectorAll(`.check-box[data-sem="${sem}"]`);
            const startInput = document.querySelector(`[data-sem-start="${sem}"]`);
            const endInput = document.querySelector(`[data-sem-end="${sem}"]`);
            const saveButton = document.querySelector(`[data-save-sem="${sem}"]`);
            const editButton = document.querySelector(`[data-edit-sem="${sem}"]`);

            card?.classList.toggle('locked', !editable);
            if (badge) {
                badge.textContent = !canEditScores
                    ? 'View and print only.'
                    : (editable
                        ? (durationSaved ? 'Duration saved. Assessment enabled.' : 'Fill in and save duration first.')
                        : 'Saved. Click Edit to change.');
                badge.className = 'lock-badge ' + (editable ? (durationSaved ? 'open' : 'pending') : 'locked');
            }

            answerButtons.forEach(button => {
                button.classList.toggle('locked', !answerReady);
                button.disabled = !answerReady;
                button.setAttribute('aria-disabled', answerReady ? 'false' : 'true');
            });

            if (startInput) startInput.disabled = !editable;
            if (endInput) endInput.disabled = !editable;
            if (saveButton) saveButton.disabled = !editable;
            setSubmitButtonsDisabled(sem, !answerReady);
            if (editButton) editButton.textContent = editable ? 'Editing' : 'Edit';
        }
    };

    applyLockState();

    document.querySelectorAll('[data-edit-sem]').forEach(button => {
        button.addEventListener('click', async () => {
            const sem = button.dataset.editSem;
            button.disabled = true;
            try {
                const data = await postJson(cfg.editSemesterUrl, { sem_number: sem });
                hydrateLockState(data.lock_state);
                applyLockState();
                showToast(data.message || `Sem ${sem} ready. Fill and save duration first.`);
            } catch (error) {
                showToast(error.message);
            } finally {
                button.disabled = false;
                applyLockState();
            }
        });
    });

    document.querySelectorAll('.save-sem').forEach(button => {
        button.addEventListener('click', async () => {
            const sem = button.dataset.saveSem;
            const start = document.querySelector(`[data-sem-start="${sem}"]`)?.value || null;
            const end = document.querySelector(`[data-sem-end="${sem}"]`)?.value || null;

            if (!start || !end) {
                showToast('Fill in From and Until dates before saving duration.');
                return;
            }

            button.disabled = true;
            try {
                const data = await postJson(cfg.saveSemesterUrl, {
                    sem_number: sem,
                    start_date: start,
                    end_date: end,
                });
                hydrateLockState(data.lock_state);
                showToast(data.message || 'Duration saved.');
            } catch (error) {
                showToast(error.message);
            } finally {
                button.disabled = false;
                applyLockState();
            }
        });
    });

    document.querySelectorAll('.check-box').forEach(button => {
        button.addEventListener('click', () => {
            if (button.disabled) return;

            const selector = `.check-box[data-sem="${button.dataset.sem}"][data-module="${button.dataset.module}"][data-item="${button.dataset.item}"]`;
            const wasSelected = button.classList.contains('selected');

            document.querySelectorAll(selector).forEach(btn => {
                btn.classList.remove('selected', 'no');
                btn.textContent = '';
            });

            if (!wasSelected) {
                button.classList.add('selected');
                if (button.dataset.answer === 'no') button.classList.add('no');
                button.textContent = '✓';
            }
        });
    });

    const collectResponsesForSem = (sem) => Array.from(document.querySelectorAll(`.check-box.selected[data-sem="${sem}"]`)).map(btn => ({
        module_key: btn.dataset.module,
        item_key: btn.dataset.item,
        answer: btn.dataset.answer,
    }));

    const submitSemester = async (sem) => postJson(cfg.submitSemesterUrl, {
        sem_number: sem,
        responses: collectResponsesForSem(sem),
    });

    document.querySelectorAll('.submit-sem').forEach(button => {
        button.addEventListener('click', async () => {
            const sem = button.dataset.submitSem;

            setSubmitButtonsDisabled(sem, true);
            try {
                const data = await submitSemester(sem);
                hydrateLockState(data.lock_state);
                updateScores(data.summary);
                applyLockState();
                showToast(data.message || 'Semester submitted successfully.');
            } catch (error) {
                showToast(error.message);
            } finally {
                applyLockState();
            }
        });
    });

    const submitAllAssessmentBtn = document.getElementById('submitAllAssessmentBtn');
    submitAllAssessmentBtn?.addEventListener('click', async () => {
        const editableSems = [1, 2, 3, 4].filter(sem => canAnswerSem(sem));

        if (!editableSems.length) {
            showToast('Click Edit, fill in duration, then save duration first.');
            return;
        }

        submitAllAssessmentBtn.disabled = true;
        try {
            let latestData = null;
            for (const sem of editableSems) {
                latestData = await submitSemester(sem);
                hydrateLockState(latestData.lock_state);
                if (latestData.summary) updateScores(latestData.summary);
            }
            applyLockState();
            showToast('Assessment submitted successfully.');
        } catch (error) {
            showToast(error.message);
        } finally {
            applyLockState();
        }
    });


    document.querySelectorAll('[data-report-comment]').forEach(input => {
        input.addEventListener('input', () => {
            const printValue = document.querySelector(`[data-print-comment="${input.dataset.reportComment}"]`);
            if (printValue) printValue.textContent = input.value || '';
        });
    });

    const saveReportFieldsBtn = document.getElementById('saveReportFieldsBtn');
    saveReportFieldsBtn?.addEventListener('click', async () => {
        const payload = {};
        document.querySelectorAll('[data-report-field]').forEach(input => {
            const field = input.dataset.reportField;
            let value = input.value || null;

            if (input.dataset.reportDateField && value) {
                value = normaliseDateValue(value);
            }

            if (value !== null || !(field in payload)) {
                payload[field] = value;
            }
        });
        document.querySelectorAll('[data-report-comment]').forEach(input => {
            payload[input.dataset.reportComment] = input.value || null;
        });

        saveReportFieldsBtn.disabled = true;
        try {
            const data = await postJson(cfg.saveReportFieldsUrl, payload);
            showToast(data.message || 'Report fields saved.');
        } catch (error) {
            showToast(error.message);
        } finally {
            saveReportFieldsBtn.disabled = false;
        }
    });

    document.querySelectorAll('[data-print-sem]').forEach(button => {
        button.addEventListener('click', () => {
            const sem = button.dataset.printSem;
            document.body.setAttribute('data-print-scope', `sem${sem}`);
            window.print();
        });
    });

    window.addEventListener('afterprint', () => {
        document.body.removeAttribute('data-print-scope');
    });

    function normaliseDateValue(value) {
        const trimmed = String(value || '').trim();
        const slashMatch = trimmed.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/);
        if (slashMatch) {
            const day = slashMatch[1].padStart(2, '0');
            const month = slashMatch[2].padStart(2, '0');
            return `${slashMatch[3]}-${month}-${day}`;
        }
        return trimmed;
    }

    function updateScores(summary) {
        if (!summary) return;
        Object.keys(summary).forEach(sem => {
            const semData = summary[sem];
            Object.keys(semData.modules || {}).forEach(moduleKey => {
                const score = semData.modules[moduleKey];
                document.querySelectorAll(`[data-score-achieved="${sem}-${moduleKey}"]`).forEach(cell => {
                    cell.textContent = score.yes;
                });
                document.querySelectorAll(`[data-score-assessed="${sem}-${moduleKey}"]`).forEach(cell => {
                    cell.textContent = score.total;
                });
                document.querySelectorAll(`[data-score-percentage="${sem}-${moduleKey}"]`).forEach(cell => {
                    cell.textContent = `${Number(score.percentage).toFixed(0)}%`;
                });
            });
        });
    }
})();
