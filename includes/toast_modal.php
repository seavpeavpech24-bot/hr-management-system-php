<!-- Toast Notification -->
<div id="toast" class="fixed top-4 right-4 z-50 hidden">
    <div id="toastContent" class="bg-white shadow-lg rounded-lg p-4 max-w-sm border-l-4 transform transition-all duration-300">
        <div class="flex items-start">
            <div id="toastIcon" class="flex-shrink-0 mr-3"></div>
            <div class="flex-1">
                <p id="toastTitle" class="font-semibold text-sm"></p>
                <p id="toastMessage" class="text-sm text-gray-600 mt-1"></p>
            </div>
            <button onclick="hideToast()" class="ml-3 text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl p-6 max-w-md w-full">
        <div class="flex items-center mb-4">
            <div class="flex-shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mr-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <div>
                <h3 id="confirmTitle" class="text-lg font-semibold text-gray-900">Confirm Action</h3>
                <p id="confirmMessage" class="text-sm text-gray-600 mt-1">Are you sure?</p>
            </div>
        </div>
        
        <div class="flex gap-3 mt-6">
            <button onclick="closeConfirmModal()" 
                    class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
            <button id="confirmButton" 
                    class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
// Toast Notification System
function showToast(title, message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastContent = document.getElementById('toastContent');
    const toastIcon = document.getElementById('toastIcon');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');
    
    // Set icon and colors based on type
    const types = {
        success: {
            icon: '<i class="fas fa-check-circle text-2xl text-green-600"></i>',
            border: 'border-green-500',
            titleColor: 'text-green-900'
        },
        error: {
            icon: '<i class="fas fa-times-circle text-2xl text-red-600"></i>',
            border: 'border-red-500',
            titleColor: 'text-red-900'
        },
        warning: {
            icon: '<i class="fas fa-exclamation-triangle text-2xl text-yellow-600"></i>',
            border: 'border-yellow-500',
            titleColor: 'text-yellow-900'
        },
        info: {
            icon: '<i class="fas fa-info-circle text-2xl text-blue-600"></i>',
            border: 'border-blue-500',
            titleColor: 'text-blue-900'
        }
    };
    
    const config = types[type] || types.success;
    
    toastIcon.innerHTML = config.icon;
    toastTitle.textContent = title;
    toastTitle.className = `font-semibold text-sm ${config.titleColor}`;
    toastMessage.textContent = message;
    
    // Remove old border classes and add new one
    toastContent.className = `bg-white shadow-lg rounded-lg p-4 max-w-sm border-l-4 transform transition-all duration-300 ${config.border}`;
    
    // Show toast
    toast.classList.remove('hidden');
    setTimeout(() => {
        toast.classList.add('animate-slide-in');
    }, 10);
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        hideToast();
    }, 5000);
}

function hideToast() {
    const toast = document.getElementById('toast');
    toast.classList.add('opacity-0');
    setTimeout(() => {
        toast.classList.add('hidden');
        toast.classList.remove('opacity-0', 'animate-slide-in');
    }, 300);
}

// Confirmation Modal System
let confirmCallback = null;

function showConfirmModal(title, message, onConfirm, confirmText = 'Confirm', confirmClass = 'bg-red-600 hover:bg-red-700') {
    const modal = document.getElementById('confirmModal');
    const confirmTitle = document.getElementById('confirmTitle');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmButton = document.getElementById('confirmButton');
    
    confirmTitle.textContent = title;
    confirmMessage.textContent = message;
    confirmButton.textContent = confirmText;
    confirmButton.className = `flex-1 px-4 py-2 text-white rounded-lg transition-colors ${confirmClass}`;
    
    confirmCallback = onConfirm;
    modal.classList.remove('hidden');
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    modal.classList.add('hidden');
    confirmCallback = null;
}

function executeConfirm() {
    if (confirmCallback) {
        confirmCallback();
    }
    closeConfirmModal();
}

// Attach confirm button click
document.addEventListener('DOMContentLoaded', function() {
    const confirmBtn = document.getElementById('confirmButton');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', executeConfirm);
    }
    
    // Close modal on escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeConfirmModal();
        }
    });
    
    // Close modal on background click
    const confirmModal = document.getElementById('confirmModal');
    if (confirmModal) {
        confirmModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeConfirmModal();
            }
        });
    }
});

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    .animate-slide-in {
        animation: slideIn 0.3s ease-out;
    }
`;
document.head.appendChild(style);
</script>
