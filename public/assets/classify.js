(() => {
    const searchInput = document.getElementById('ingredient-search');
    const suggestionsBox = document.getElementById('ingredient-suggestions');
    const rowsBody = document.getElementById('ingredient-rows');
    const emptyRow = document.getElementById('empty-row');
    const hiddenInputs = document.getElementById('hidden-inputs');
    const classifyBtn = document.getElementById('classify-btn');
    const totalCells = {
        calories: document.getElementById('total-calories'),
        protein: document.getElementById('total-protein'),
        fat: document.getElementById('total-fat'),
        carbohydrate: document.getElementById('total-carbohydrate'),
    };

    if (!searchInput) {
        return;
    }

    let items = [];
    let rowRefs = [];
    let debounceTimer = null;

    function fmt(n) {
        return (Math.round(n * 10) / 10).toString();
    }

    function scaledValues(item) {
        const scale = item.grams / parseFloat(item.serving_grams);
        return {
            calories: parseFloat(item.calories) * scale,
            protein: parseFloat(item.protein) * scale,
            fat: parseFloat(item.fat) * scale,
            carbohydrate: parseFloat(item.carbohydrate) * scale,
        };
    }

    function updateTotals() {
        const totals = { calories: 0, protein: 0, fat: 0, carbohydrate: 0 };
        items.forEach((item) => {
            const scaled = scaledValues(item);
            totals.calories += scaled.calories;
            totals.protein += scaled.protein;
            totals.fat += scaled.fat;
            totals.carbohydrate += scaled.carbohydrate;
        });
        Object.keys(totalCells).forEach((key) => {
            totalCells[key].textContent = fmt(totals[key]);
        });
    }

    function syncHiddenInputs() {
        hiddenInputs.innerHTML = '';
        items.forEach((item, index) => {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `items[${index}][food_id]`;
            idInput.value = item.id;
            hiddenInputs.appendChild(idInput);

            const gramsInput = document.createElement('input');
            gramsInput.type = 'hidden';
            gramsInput.name = `items[${index}][grams]`;
            gramsInput.value = item.grams;
            hiddenInputs.appendChild(gramsInput);
        });

        classifyBtn.disabled = items.length === 0;
    }

    // Only updates this row's computed cells (not the grams <input> itself),
    // so the field keeps focus/cursor position while the user is typing.
    function updateComputedForRow(index) {
        const scaled = scaledValues(items[index]);
        const cells = rowRefs[index].cells;
        cells.calories.textContent = fmt(scaled.calories);
        cells.protein.textContent = fmt(scaled.protein);
        cells.fat.textContent = fmt(scaled.fat);
        cells.carbohydrate.textContent = fmt(scaled.carbohydrate);
    }

    function renderRows() {
        rowsBody.innerHTML = '';
        rowRefs = [];

        if (items.length === 0) {
            rowsBody.appendChild(emptyRow);
            return;
        }

        items.forEach((item, index) => {
            const scaled = scaledValues(item);
            const tr = document.createElement('tr');

            const nameTd = document.createElement('td');
            nameTd.textContent = item.food_name;
            tr.appendChild(nameTd);

            const gramsTd = document.createElement('td');
            const gramsInput = document.createElement('input');
            gramsInput.type = 'number';
            gramsInput.min = '1';
            gramsInput.step = '1';
            gramsInput.value = item.grams;
            gramsInput.style.width = '90px';
            gramsInput.addEventListener('input', () => {
                items[index].grams = parseFloat(gramsInput.value) || 0;
                updateComputedForRow(index);
                updateTotals();
                syncHiddenInputs();
            });
            gramsTd.appendChild(gramsInput);
            tr.appendChild(gramsTd);

            const cells = {};
            ['calories', 'protein', 'fat', 'carbohydrate'].forEach((key) => {
                const td = document.createElement('td');
                td.textContent = fmt(scaled[key]);
                tr.appendChild(td);
                cells[key] = td;
            });

            const actionTd = document.createElement('td');
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.textContent = 'Remove';
            removeBtn.style.cssText = 'background:none;border:none;color:#b3261e;cursor:pointer;padding:0;font-size:0.85rem;';
            removeBtn.addEventListener('click', () => {
                items.splice(index, 1);
                renderRows();
                updateTotals();
                syncHiddenInputs();
            });
            actionTd.appendChild(removeBtn);
            tr.appendChild(actionTd);

            rowsBody.appendChild(tr);
            rowRefs[index] = { tr, gramsInput, cells };
        });
    }

    function clearSuggestions() {
        suggestionsBox.innerHTML = '';
        suggestionsBox.style.display = 'none';
    }

    function renderSuggestions(matches) {
        suggestionsBox.innerHTML = '';

        if (matches.length === 0) {
            clearSuggestions();
            return;
        }

        matches.forEach((food) => {
            const option = document.createElement('div');
            option.className = 'suggestion-item';
            option.textContent = `${food.food_name} — ${food.serving_grams}g: ${Math.round(food.calories)} kal, ${food.category}`;
            option.addEventListener('click', () => {
                items.push({
                    id: food.id,
                    food_name: food.food_name,
                    serving_grams: food.serving_grams,
                    calories: food.calories,
                    protein: food.protein,
                    fat: food.fat,
                    carbohydrate: food.carbohydrate,
                    grams: parseFloat(food.serving_grams),
                });
                searchInput.value = '';
                clearSuggestions();
                renderRows();
                updateTotals();
                syncHiddenInputs();
            });
            suggestionsBox.appendChild(option);
        });

        suggestionsBox.style.display = 'block';
    }

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim();
        clearTimeout(debounceTimer);

        if (query.length < 2) {
            clearSuggestions();
            return;
        }

        debounceTimer = setTimeout(() => {
            fetch(`food_search.php?q=${encodeURIComponent(query)}`)
                .then((response) => response.json())
                .then(renderSuggestions)
                .catch(() => clearSuggestions());
        }, 200);
    });

    document.addEventListener('click', (event) => {
        if (event.target !== searchInput && !suggestionsBox.contains(event.target)) {
            clearSuggestions();
        }
    });

    renderRows();
    updateTotals();
    syncHiddenInputs();
})();
