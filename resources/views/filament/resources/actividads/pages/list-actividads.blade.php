<x-filament-panels::page>
    {{-- @parent es crucial: aquí se renderiza la tabla original de Filament --}}
    @parent

    {{-- Aquí inyectamos el JS del árbol --}}
    <script>
        function toggleTreeRow(parentId, btn) {
            // Verificamos si actualmente está colapsado
            const isCollapsed = btn.classList.contains('collapsed');
            
            // Cambiamos el icono del botón
            if (isCollapsed) {
                btn.classList.remove('collapsed');
                btn.textContent = '−';
            } else {
                btn.classList.add('collapsed');
                btn.textContent = '+';
            }

            // Buscamos la fila padre para obtener su ruta
            const parentRow = document.querySelector(`tr[data-id="${parentId}"]`);
            if (!parentRow) return;
            
            const parentRuta = parentRow.getAttribute('data-ruta');
            if (!parentRuta) return;

            // Buscamos todas las filas que tengan una ruta que empiece por la ruta del padre
            const allRows = document.querySelectorAll('tr[data-ruta]');
            
            allRows.forEach(row => {
                const ruta = row.getAttribute('data-ruta');
                // Si la ruta de la fila actual contiene la ruta del padre, es su hija
                if (ruta && ruta.startsWith(parentRuta + '/')) {
                    row.style.display = isCollapsed ? '' : 'none';
                }
            });
        }
    </script>
</x-filament-panels::page>