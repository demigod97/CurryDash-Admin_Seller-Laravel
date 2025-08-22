'use strict';

(function() {
    // === 1. DOM ELEMENT REFERENCES ===
    const form = document.getElementById('package-form');
    if (!form) return; // Stop if the form is not on the page

    const groupsContainer = document.getElementById('groups-container');
    const addGroupButton = document.getElementById('add-group');

    // === 2. STATE MANAGEMENT ===
    const state = {
        isSubmitting: false,
        groups: window.__PACKAGE__ ? window.__PACKAGE__.configurations.map(cfg => ({
            id: cfg.id,
            group_title: cfg.group_title,
            min_choices: cfg.min_choices,
            max_choices: cfg.max_choices,
            options: (cfg.options || []).map(opt => ({
                id: opt.id,
                food_id: opt.food_id,
                additional_charge: parseFloat(opt.additional_charge || 0),
                food_name: opt.food?.name || `Food ID #${opt.food_id}`,
            }))
        })) : []
    };

    // === 3. RENDER FUNCTIONS (THE VIEW) ===
    function render() {
        if (!groupsContainer) return;

        groupsContainer.innerHTML = ''; // Clear previous content

        if (state.groups.length === 0) {
            groupsContainer.innerHTML = `<div class="text-center p-4 text-muted">${window.__TRANSLATIONS__.no_groups_added_yet}</div>`;
            return;
        }

        state.groups.forEach((group, groupIndex) => {
            const groupCard = document.createElement('div');
            groupCard.className = 'card mb-3';

            const optionsHtml = group.options.length > 0 ? `
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>${window.__TRANSLATIONS__.food_name}</th><th style="width: 180px;">${window.__TRANSLATIONS__.additional_charge}</th><th class="text-center" style="width: 80px;">${window.__TRANSLATIONS__.actions}</th></tr></thead>
                        <tbody>${group.options.map((opt, optIndex) => `
                            <tr>
                                <td>${opt.food_name}</td>
                                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" value="${opt.additional_charge}" data-bind="option_charge" data-g-index="${groupIndex}" data-o-index="${optIndex}"></td>
                                <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-action="remove-option" data-g-index="${groupIndex}" data-o-index="${optIndex}">&times;</button></td>
                            </tr>`).join('')}
                        </tbody>
                    </table>
                </div>
            ` : `<div class="text-center p-2 text-muted">${window.__TRANSLATIONS__.no_options_added_yet}</div>`;

            groupCard.innerHTML = `
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">${group.group_title || `Group #${groupIndex + 1}`}</h5>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-action="remove-group" data-index="${groupIndex}">${window.__TRANSLATIONS__.remove_group}</button>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">${window.__TRANSLATIONS__.group_title}</label><input type="text" class="form-control" value="${group.group_title}" placeholder="${window.__TRANSLATIONS__.group_title_placeholder}" data-bind="group_title" data-index="${groupIndex}"></div>
                        <div class="col-md-4"><label class="form-label">${window.__TRANSLATIONS__.min_choices}</label><input type="number" min="0" class="form-control" value="${group.min_choices}" data-bind="min_choices" data-index="${groupIndex}"></div>
                        <div class="col-md-4"><label class="form-label">${window.__TRANSLATIONS__.max_choices}</label><input type="number" min="1" class="form-control" value="${group.max_choices}" data-bind="max_choices" data-index="${groupIndex}"></div>
                    </div>
                    <hr><h6>Options</h6>
                    <div class="mb-3 position-relative">
                        <input type="text" class="form-control js-food-search" data-g-index="${groupIndex}" placeholder="${window.__TRANSLATIONS__.search_food_placeholder}">
                        <div class="search-results-container"></div>
                    </div>
                    <div class="options-container">${optionsHtml}</div>
                </div>`;

            groupsContainer.appendChild(groupCard);
        });
    }

    // === 4. HELPER FUNCTIONS (ACTIONS & LOGIC) ===
    function debounce(func, delay = 350) {
        let timeout;
        return (...args) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    }

    const handleFoodSearch = debounce(async (input) => {
        const query = input.value.trim(), groupIndex = input.dataset.gIndex;
        const resultsContainer = input.nextElementSibling;
        resultsContainer.innerHTML = '';
        if (query.length < 2) return;
        try {
            const res = await fetch(`${window.__ENDPOINTS__.searchFoods}?q=${encodeURIComponent(query)}`, {
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!res.ok) throw new Error('Search request failed');
            const foods = await res.json();
            const list = document.createElement('ul');
            list.className = 'list-group position-absolute w-100 shadow-sm';
            list.style.zIndex = 1000;
            if (foods.length > 0) {
                foods.forEach(food => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item list-group-item-action cursor-pointer';
                    li.textContent = food.name;
                    li.addEventListener('click', () => {
                        // Action: Add option
                        const group = state.groups[groupIndex];
                        if (group && !group.options.some(o => o.food_id === food.id)) {
                            group.options.push({ id: null, food_id: food.id, food_name: food.name, additional_charge: 0 });
                            render(); // Re-render everything after adding
                        }
                        input.value = '';
                        resultsContainer.innerHTML = '';
                    });
                    list.appendChild(li);
                });
            } else {
                list.innerHTML = `<li class="list-group-item text-muted small">${window.__TRANSLATIONS__.no_food_found}</li>`;
            }
            resultsContainer.appendChild(list);
        } catch(e) { console.error(e); }
    }, 350);

    async function handleFormSubmit(event) {
        event.preventDefault();
        if (state.isSubmitting) return;
    
        // --- 1. Client-side Validation ---
        for(const group of state.groups) {
            if (group.max_choices < group.min_choices) {
                alert('Max choices cannot be less than min choices for group: ' + group.group_title);
                return;
            }
        }
    
        state.isSubmitting = true;
        // You could show a loading spinner here
    
        // --- 2. Build FormData ---
        // This starts with all the static inputs like name, price, description, etc.
        const formData = new FormData(form); 
        
        // Append the dynamic configurations data as a JSON string. We'll decode this in the controller.
        formData.append('configurations', JSON.stringify(state.groups));
    
        // NOTE: The spartan-multi-image-picker automatically adds 'images[]' files to the FormData.
        // The cover image 'image' is also automatically included because it's a standard file input in the form.
    
        const isUpdate = !!window.__PACKAGE__;
        const url = isUpdate ? window.__ENDPOINTS__.update : window.__ENDPOINTS__.store;
    
        try {
            // --- 3. Send FormData via Fetch ---
            const response = await fetch(url, {
                method: 'POST',
                body: formData, // Send the FormData object directly
                headers: {
                    // IMPORTANT: DO NOT set 'Content-Type'. The browser sets it automatically
                    // for FormData, including the required 'boundary' for file uploads.
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
    
            const data = await response.json(); // Wait for the JSON response from the controller
    
            if (response.ok && data.success) {
                if (typeof toastr !== 'undefined') toastr.success(data.message);
                else alert(data.message);
                setTimeout(() => { window.location.href = form.dataset.redirectUrl; }, 1000);
            } else {
                // Handle validation errors returned by Laravel
                if (response.status === 422 && data.errors) {
                    let errorString = Object.values(data.errors).map(err => err.join('\n')).join('\n');
                    alert(errorString);
                } else {
                    throw new Error(data.message || 'Submission failed.');
                }
            }
        } catch (error) {
            console.error('Submission error:', error);
            alert(`Error: ${error.message}`);
        } finally {
            state.isSubmitting = false;
            // Hide loading spinner
        }
    }
    // === 5. INITIALIZATION AND EVENT LISTENERS ===
    function initialize() {
        // --- Static Listeners (attached once) ---
        addGroupButton.addEventListener('click', () => {
            state.groups.push({ id: null, group_title: '', min_choices: 1, max_choices: 1, options: [] });
            render();
        });
        
        form.addEventListener('submit', handleFormSubmit);

        // --- Delegated Event Listeners (for dynamic content) ---
        groupsContainer.addEventListener('click', (event) => {
            const action = event.target.dataset.action;
            if (!action) return;

            if (action === 'remove-group') {
                state.groups.splice(event.target.dataset.index, 1);
                render();
            } else if (action === 'remove-option') {
                state.groups[event.target.dataset.gIndex].options.splice(event.target.dataset.oIndex, 1);
                render();
            }
        });

        groupsContainer.addEventListener('input', (event) => {
            const target = event.target;
            const bind = target.dataset.bind;
            if (!bind) return;
            
            const value = target.type === 'number' ? parseFloat(target.value) || 0 : target.value;

            if (bind.startsWith('group_')) {
                const group = state.groups[target.dataset.index];
                if (group) group[bind] = value;
                if (bind === 'group_title') {
                    // Targeted update for focus bug
                    const titleEl = target.closest('.card').querySelector('.card-title');
                    if (titleEl) titleEl.textContent = value || `Group #${parseInt(target.dataset.index) + 1}`;
                }
            } else if (bind === 'option_charge') {
                const option = state.groups[target.dataset.gIndex]?.options[target.dataset.oIndex];
                if (option) option.additional_charge = value;
            }
        });
        
        groupsContainer.addEventListener('keyup', (event) => {
            if (event.target.classList.contains('js-food-search')) {
                handleFoodSearch(event.target);
            }
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('.position-relative')) {
                document.querySelectorAll('.search-results-container').forEach(el => el.innerHTML = '');
            }
        });
        
        render(); // Initial page render
    }
    
    initialize();

})();