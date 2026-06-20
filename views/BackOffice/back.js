// back.js

function toggleForm() {
    const formSection = document.getElementById('formSection');
    const toggleBtn = document.querySelector('.toggle-form-btn');
    const isVisible = formSection.style.display !== 'none';
    
    if (isVisible) {
        formSection.style.display = 'none';
        toggleBtn.innerHTML = '<i class="fas fa-plus"></i> Nouvel article';
        const url = new URL(window.location);
        url.searchParams.delete('form');
        window.history.replaceState({}, document.title, url.toString());
    } else {
        formSection.style.display = 'block';
        toggleBtn.innerHTML = '<i class="fas fa-minus"></i> Fermer le formulaire';
        const url = new URL(window.location);
        url.searchParams.set('form', 'ouvert');
        window.history.replaceState({}, document.title, url.toString());
    }
}

function switchTab(tabName, event) { // attention à ajouter "event"
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    document.querySelectorAll('.tab').forEach(button => {
        button.classList.remove('active');
    });
    
    document.getElementById(tabName + '-tab').classList.add('active');
    if(event) event.target.classList.add('active');
    
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, document.title, url.toString());
}

function toggleComment(commentId) {
    if (confirm('Voulez-vous changer le statut de ce commentaire ?')) {
        window.location.href = 'back.php?toggle_comment=' + commentId + '&tab=comments';
    }
}

function deleteComment(commentId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer définitivement ce commentaire ?')) {
        window.location.href = 'back.php?delete_comment=' + commentId + '&tab=comments';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const currentTab = window.currentTab; // on définira cette variable dans le HTML
    if (currentTab) {
        document.querySelectorAll('.tab').forEach(button => {
            button.classList.remove('active');
        });
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        const btn = document.querySelector(`.tab[onclick="switchTab('${currentTab}', event)"]`);
        if(btn) btn.classList.add('active');
        const tabContent = document.getElementById(currentTab + '-tab');
        if(tabContent) tabContent.classList.add('active');
    }

    if(window.editing) {
        const formSection = document.getElementById('formSection');
        const toggleBtn = document.querySelector('.toggle-form-btn');
        formSection.style.display = 'block';
        toggleBtn.innerHTML = '<i class="fas fa-minus"></i> Fermer le formulaire';
    }
});
