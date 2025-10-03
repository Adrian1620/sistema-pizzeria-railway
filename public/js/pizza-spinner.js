/**
 * Pizza Spinner - Sistema de carga personalizado
 * Maneja spinners con el ícono de pizza para diferentes acciones
 */

class PizzaSpinner {
    constructor() {
        this.isActive = false;
    }

    /**
     * Muestra el spinner principal con overlay
     * @param {string} message - Mensaje a mostrar (opcional)
     * @param {boolean} bounce - Si debe hacer efecto de rebote (opcional)
     */
    show(message = 'Procesando...', bounce = false) {
        if (this.isActive) return;

        this.isActive = true;
        document.body.classList.add('spinner-active');

        const overlay = document.createElement('div');
        overlay.className = 'pizza-spinner-overlay';
        overlay.id = 'pizza-spinner-overlay';

        const container = document.createElement('div');
        container.className = 'pizza-spinner-container';

        const spinner = document.createElement('div');
        spinner.className = bounce ? 'pizza-spinner pizza-spinner-bounce' : 'pizza-spinner';

        const img = document.createElement('img');
        img.src = 'images/icons/pizza-icon.png';
        img.alt = 'Cargando...';
        img.style.filter = 'drop-shadow(0 0 10px rgba(255, 165, 0, 0.8))';

        const text = document.createElement('div');
        text.className = 'pizza-spinner-text';
        text.textContent = message;

        spinner.appendChild(img);
        container.appendChild(spinner);
        container.appendChild(text);
        overlay.appendChild(container);

        document.body.appendChild(overlay);

        // Efecto de aparición suave
        setTimeout(() => {
            overlay.style.opacity = '1';
        }, 10);
    }

    /**
     * Oculta el spinner principal
     */
    hide() {
        if (!this.isActive) return;

        const overlay = document.getElementById('pizza-spinner-overlay');
        if (overlay) {
            overlay.style.opacity = '0';
            setTimeout(() => {
                overlay.remove();
                document.body.classList.remove('spinner-active');
                this.isActive = false;
            }, 300);
        }
    }

    /**
     * Muestra spinner en un botón específico
     * @param {string} buttonId - ID del botón
     * @param {string} originalText - Texto original del botón
     */
    showInButton(buttonId, originalText = 'Procesando...') {
        const button = document.getElementById(buttonId);
        if (!button) return;

        button.disabled = true;
        button.dataset.originalText = button.textContent;
        
        const spinner = document.createElement('div');
        spinner.className = 'pizza-spinner-small';
        spinner.innerHTML = '<img src="images/icons/pizza-icon.png" alt="Cargando">';
        
        button.innerHTML = '';
        button.appendChild(spinner);
        button.appendChild(document.createTextNode(' ' + originalText));
    }

    /**
     * Restaura el botón a su estado original
     * @param {string} buttonId - ID del botón
     */
    hideFromButton(buttonId) {
        const button = document.getElementById(buttonId);
        if (!button || !button.dataset.originalText) return;

        button.disabled = false;
        button.textContent = button.dataset.originalText;
        delete button.dataset.originalText;
    }

    /**
     * Spinner para formularios (especialmente pedidos)
     */
    showForForm(formId, message = 'Procesando pedido...') {
        const form = document.getElementById(formId);
        if (form) {
            form.style.opacity = '0.6';
            form.style.pointerEvents = 'none';
        }
        this.show(message, true);
    }

    /**
     * Oculta spinner de formulario
     */
    hideForForm(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.style.opacity = '1';
            form.style.pointerEvents = 'auto';
        }
        this.hide();
    }
}

// Instancia global
const pizzaSpinner = new PizzaSpinner();

// Funciones de conveniencia
function showPizzaSpinner(message, bounce = false) {
    pizzaSpinner.show(message, bounce);
}

function hidePizzaSpinner() {
    pizzaSpinner.hide();
}

function showButtonSpinner(buttonId, text = 'Procesando...') {
    pizzaSpinner.showInButton(buttonId, text);
}

function hideButtonSpinner(buttonId) {
    pizzaSpinner.hideFromButton(buttonId);
}

function showFormSpinner(formId, message = 'Procesando pedido...') {
    pizzaSpinner.showForForm(formId, message);
}

function hideFormSpinner(formId) {
    pizzaSpinner.hideForForm(formId);
}

// Auto-hide después de 10 segundos como seguridad
function autoHideSpinner() {
    setTimeout(() => {
        if (pizzaSpinner.isActive) {
            console.warn('Pizza Spinner: Auto-hiding after 10 seconds');
            hidePizzaSpinner();
        }
    }, 10000);
}
