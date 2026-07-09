(() => {
    const searchInput = document.getElementById('food-search-input');
    const suggestionsBox = document.getElementById('food-search-suggestions');

    if (!searchInput || !suggestionsBox) {
        return;
    }

    let debounceTimer = null;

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
                searchInput.value = food.food_name;
                clearSuggestions();
                searchInput.form.submit();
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
})();
