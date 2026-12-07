document.addEventListener('DOMContentLoaded', init);

const BASE_URI = 'http://localhost:8000/todopal/api/';
let todos = [];

function init() {
    setInitialColourMode();
    checkAndRedirect('home', loadTodos);
}

function setInitialColourMode() {
    const colorMode = localStorage.getItem('todopal_color');
    if (colorMode) {
        toggleColourMode(colorMode);
    } else {
        // matchMedia() always returns an object, so the answer is in its .matches property.
        toggleColourMode(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    }
}

function toggleColourMode(mode) {
    document.documentElement.setAttribute('data-bs-theme', mode);
    const switcher = document.getElementById('color-switch-area');
    if (mode === 'dark') {
        switcher.innerHTML = '<i class="bi-moon-stars-fill"></i>';
    } else {
        switcher.innerHTML = '<i class="bi-sun-fill"></i>';
    }
    localStorage.setItem('todopal_color', mode);
}

async function showView(view) {
    if (view) {
        return fetch(`includes/${view}.html`)
            .then(res => res.text())
            .then(html => document.getElementById('mainContent').innerHTML = html);
    }
    return null;
}

async function isValidToken(token, user, cb) {
    return fetch(`${BASE_URI}token`, {
        headers: {
            'X-Api-Key': token,
            'X-Api-User': user
        }
    })
        .then(res => res.json())
        .then(res => cb(res.data.valid));
}

function getFormData(object) {
    const formData = new FormData();
    Object.keys(object).forEach(key => formData.append(key, object[key]));
    return formData;
}

// Titles and notes are typed by users, so they must be escaped before they go into HTML.
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function checkAndRedirect(redirect = null, cb = null) {
    let token = localStorage.getItem('todopal_token');

    if (!token) {
        showView('login').then(() => bindLogin(redirect, cb));
    } else {
        let user = localStorage.getItem('todopal_user');
        isValidToken(token, user, (valid) => {
            if (valid) {
                showView(redirect).then(cb);
            } else {
                showView('login').then(() => bindLogin(redirect, cb));
            }
        });
    }
}

function bindLogin(redirect, cb) {
    document.getElementById('loginForm').addEventListener('submit', (evt) => {
        evt.preventDefault();
        fetch(`${BASE_URI}login`, {
            mode: 'cors',
            method: 'POST',
            body: new FormData(document.getElementById('loginForm'))
        })
            .then(res => res.json())
            .then(res => {
                if (!res.data) {
                    alert(res.error);
                    return;
                }
                localStorage.setItem('todopal_token', res.data.token);
                localStorage.setItem('todopal_user', res.data.user);
                showView(redirect).then(cb);
            })
            .catch(err => console.error(err));
    });
}

function bindHome() {
    document.getElementById('todoForm').addEventListener('submit', (evt) => {
        evt.preventDefault();
        const todoData = new FormData(document.getElementById('todoForm'));
        checkAndRedirect('home', () => {
            fetch(`${BASE_URI}todo`, {
                mode: 'cors',
                method: 'POST',
                headers: {
                    'X-Api-Key': localStorage.getItem('todopal_token'),
                    'X-Api-User': localStorage.getItem('todopal_user')
                },
                body: todoData
            })
                .then(loadTodos)
                .catch(err => console.error(err));
        });
    });
}

function loadTodos() {
    checkAndRedirect('home', () => {
        fetch(`${BASE_URI}todo`, {
            mode: 'cors',
            method: 'GET',
            headers: {
                'X-Api-Key': localStorage.getItem('todopal_token'),
                'X-Api-User': localStorage.getItem('todopal_user')
            }
        })
            .then(res => res.json())
            .then(res => {
                todos = res.data ?? [];
                displayTodos();
                bindHome();
            })
            .catch(err => console.error(err));
    });
}

function displayTodos() {
    let html = '';
    if (todos.length === 0) {
        html = '<p>You have no todos yet!</p>';
    } else {
        html = '<ul class="list-group">';
        let arrId = 0;
        for (const todo of todos) {
            html += `<li class="list-group-item">
                <div class="row">
                    <div class="col-1 d-flex justify-content-center align-items-center">
                        <input onclick="checkTodo(event, ${arrId})" class="form-check-input me-1 check-large" type="checkbox" id="checkbox-${arrId}" ${todo.complete ? 'checked' : ''}>
                    </div>
                    <div class="col-10">
                        <label class="form-check-label ${todo.complete ? 'completed' : ''}" for="checkbox-${arrId}">${escapeHtml(todo.title)}</label>
                        <br>
                        <small class="${todo.complete ? 'completed' : ''}">${escapeHtml(todo.notes)}</small>
                    </div>
                    <div class="col-1 d-flex justify-content-center align-items-center">
                        <button onclick="deleteTodo(${arrId})" class="btn btn-danger" aria-label="Delete"><i class="bi bi-trash-fill"></i></button>
                    </div>
                </div>
            </li>`;
            arrId++;
        }
        html += '</ul>';
    }
    document.getElementById('todo-items').innerHTML = html;
}

function deleteTodo(localTodoId) {
    const todo = todos[localTodoId];
    checkAndRedirect('home', () => {
        fetch(`${BASE_URI}todo/${todo.id}`, {
            mode: 'cors',
            method: 'DELETE',
            headers: {
                'X-Api-Key': localStorage.getItem('todopal_token'),
                'X-Api-User': localStorage.getItem('todopal_user')
            }
        })
            .then(loadTodos)
            .catch(err => console.error(err));
    });
}

function checkTodo(evt, localTodoId) {
    const todo = todos[localTodoId];
    todo.complete = evt.target.checked;
    checkAndRedirect('home', () => {
        fetch(`${BASE_URI}todo`, {
            mode: 'cors',
            method: 'PATCH',
            headers: {
                'X-Api-Key': localStorage.getItem('todopal_token'),
                'X-Api-User': localStorage.getItem('todopal_user')
            },
            // Only the fields the API reads. A todo with no notes would otherwise send the text "null".
            body: getFormData({ id: todo.id, title: todo.title, notes: todo.notes ?? '', complete: todo.complete })
        })
            .then(loadTodos)
            .catch(err => console.error(err));
    });
}

function registerUser() {
    showView('register').then(() => {
        document.getElementById('registerForm').addEventListener('submit', (evt) => {
            evt.preventDefault();
            fetch(`${BASE_URI}user`, {
                mode: 'cors',
                method: 'POST',
                body: new FormData(document.getElementById('registerForm'))
            })
                .then(res => res.json())
                .then(res => {
                    if (res.error) {
                        alert(res.error);
                        return;
                    }
                    showView('login').then(() => bindLogin('home', loadTodos));
                })
                .catch(err => console.error(err));
        });
    });
}
