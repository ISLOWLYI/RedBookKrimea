/**
 * Красная книга Республики Крым
 * Менеджер авторизации (Auth Manager)
 * Обработка входа, регистрации и выхода пользователя
 */

class AuthManager {
    constructor() {
        this.apiBaseUrl = 'server/api';
        this.currentUser = null;
        this.init();
    }

    /**
     * Инициализация менеджера авторизации
     */
    init() {
        // Проверяем сохраненную сессию
        const savedUser = localStorage.getItem('redbook_user');
        if (savedUser) {
            this.currentUser = JSON.parse(savedUser);
            this.updateUI(true);
        } else {
            this.showLoginForm();
        }

        // Навешиваем обработчики событий на формы
        this.attachEventListeners();
    }

    /**
     * Навешивание обработчиков событий
     */
    attachEventListeners() {
        // Форма входа
        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }

        // Форма регистрации
        const registerForm = document.getElementById('register-form');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => this.handleRegister(e));
        }

        // Кнопка выхода
        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', () => this.handleLogout());
        }

        // Переключение между формами
        const showRegisterLink = document.getElementById('show-register');
        if (showRegisterLink) {
            showRegisterLink.addEventListener('click', (e) => {
                e.preventDefault();
                this.showRegisterForm();
            });
        }

        const showLoginLink = document.getElementById('show-login');
        if (showLoginLink) {
            showLoginLink.addEventListener('click', (e) => {
                e.preventDefault();
                this.showLoginForm();
            });
        }
    }

    /**
     * Обработка входа пользователя
     */
    async handleLogin(e) {
        e.preventDefault();
        
        const username = document.getElementById('login-username').value.trim();
        const password = document.getElementById('login-password').value;
        const errorDiv = document.getElementById('login-error');
        const submitBtn = document.querySelector('#login-form button[type="submit"]');

        // Сброс ошибок
        if (errorDiv) errorDiv.textContent = '';
        if (submitBtn) submitBtn.disabled = true;

        try {
            const response = await fetch(`${this.apiBaseUrl}/auth.php?action=login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                this.currentUser = data.user;
                localStorage.setItem('redbook_user', JSON.stringify(data.user));
                this.updateUI(true);
                
                // Очищаем форму
                document.getElementById('login-form').reset();
            } else {
                throw new Error(data.message || 'Ошибка входа');
            }
        } catch (error) {
            console.error('Login error:', error);
            if (errorDiv) {
                errorDiv.textContent = error.message || 'Не удалось подключиться к серверу. Попробуйте позже.';
            }
            
            // Демо-режим: если сервер недоступен, пускаем как гостя через 2 секунды
            if (error.message.includes('Failed to fetch') || error.message.includes('network')) {
                setTimeout(() => {
                    this.enableDemoMode();
                }, 2000);
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    /**
     * Обработка регистрации пользователя
     */
    async handleRegister(e) {
        e.preventDefault();
        
        const username = document.getElementById('register-username').value.trim();
        const password = document.getElementById('register-password').value;
        const confirmPassword = document.getElementById('register-confirm-password').value;
        const errorDiv = document.getElementById('register-error');
        const submitBtn = document.querySelector('#register-form button[type="submit"]');

        // Валидация
        if (password !== confirmPassword) {
            if (errorDiv) errorDiv.textContent = 'Пароли не совпадают';
            return;
        }

        if (password.length < 6) {
            if (errorDiv) errorDiv.textContent = 'Пароль должен быть не менее 6 символов';
            return;
        }

        if (errorDiv) errorDiv.textContent = '';
        if (submitBtn) submitBtn.disabled = true;

        try {
            const response = await fetch(`${this.apiBaseUrl}/auth.php?action=register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ username, password }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                this.currentUser = data.user;
                localStorage.setItem('redbook_user', JSON.stringify(data.user));
                this.updateUI(true);
                
                // Очищаем форму
                document.getElementById('register-form').reset();
            } else {
                throw new Error(data.message || 'Ошибка регистрации');
            }
        } catch (error) {
            console.error('Register error:', error);
            if (errorDiv) {
                errorDiv.textContent = error.message || 'Не удалось подключиться к серверу';
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    /**
     * Обработка выхода
     */
    handleLogout() {
        this.currentUser = null;
        localStorage.removeItem('redbook_user');
        this.updateUI(false);
        this.showLoginForm();
        
        // Перезагружаем страницу для сброса состояния приложения
        setTimeout(() => {
            window.location.reload();
        }, 300);
    }

    /**
     * Обновление интерфейса в зависимости от статуса авторизации
     */
    updateUI(isLoggedIn) {
        const authContainer = document.getElementById('auth-container');
        const userInfo = document.getElementById('user-info');
        const appContent = document.getElementById('app-content');

        if (!authContainer || !userInfo || !appContent) return;

        if (isLoggedIn && this.currentUser) {
            // Пользователь авторизован
            authContainer.style.display = 'none';
            appContent.style.display = 'flex';
            userInfo.style.display = 'flex';
            
            // Обновляем имя пользователя
            const usernameSpan = document.getElementById('username-display');
            if (usernameSpan) {
                usernameSpan.textContent = this.currentUser.username;
            }
        } else {
            // Пользователь не авторизован
            authContainer.style.display = 'flex';
            appContent.style.display = 'none';
            userInfo.style.display = 'none';
        }
    }
    
    /**
     * Показать приложение (вызывается после успешной авторизации)
     */
    showApp() {
        this.updateUI(true);
    }

    /**
     * Показать форму входа
     */
    showLoginForm() {
        const loginForm = document.getElementById('login-form');
        const registerForm = document.getElementById('register-form');
        const formTitle = document.getElementById('form-title');
        
        if (loginForm) loginForm.style.display = 'block';
        if (registerForm) registerForm.style.display = 'none';
        if (formTitle) formTitle.textContent = 'Вход в систему';
    }

    /**
     * Показать форму регистрации
     */
    showRegisterForm() {
        const loginForm = document.getElementById('login-form');
        const registerForm = document.getElementById('register-form');
        const formTitle = document.getElementById('form-title');
        
        if (loginForm) loginForm.style.display = 'none';
        if (registerForm) registerForm.style.display = 'block';
        if (formTitle) formTitle.textContent = 'Регистрация';
    }
    
    /**
     * Переключение между формами (для совместимости со старым кодом)
     */
    toggleForm(formType) {
        if (formType === 'register') {
            this.showRegisterForm();
        } else {
            this.showLoginForm();
        }
    }

    /**
     * Демо-режим (автоматический вход при недоступности сервера)
     */
    enableDemoMode() {
        console.log('Сервер недоступен. Включаем демо-режим.');
        
        this.currentUser = {
            id: 0,
            username: 'admin (demo)',
            role: 'admin'
        };
        
        localStorage.setItem('redbook_user', JSON.stringify(this.currentUser));
        this.updateUI(true);
        
        // Показываем уведомление о демо-режиме
        this.showDemoNotification();
    }

    /**
     * Показать уведомление о демо-режиме
     */
    showDemoNotification() {
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-lg z-50 max-w-sm';
        notification.innerHTML = `
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium">Демо-режим</p>
                    <p class="text-xs mt-1">Сервер недоступен. Вы вошли как демонстрационный пользователь.</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-auto -mx-1.5 -my-1.5 rounded-lg p-1.5 inline-flex h-8 w-8 hover:bg-yellow-200 focus:ring-2 focus:ring-yellow-400">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        `;
        document.body.appendChild(notification);
        
        // Автозакрытие через 10 секунд
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 10000);
    }

    /**
     * Проверка авторизации (для использования в других модулях)
     */
    isAuthenticated() {
        return this.currentUser !== null;
    }

    /**
     * Получение текущего пользователя
     */
    getCurrentUser() {
        return this.currentUser;
    }
}

// Инициализация после загрузки DOM
document.addEventListener('DOMContentLoaded', () => {
    window.authManager = new AuthManager();
});
