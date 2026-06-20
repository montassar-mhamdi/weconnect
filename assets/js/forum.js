// =========================================================
// WECONNECT FORUM - JavaScript pour les interactions
// =========================================================

document.addEventListener('DOMContentLoaded', function() {
    // Prévisualisation d'image lors de l'upload
    const imageInput = document.getElementById('post-image');
    const imagePreview = document.getElementById('image-preview');
    
    if(imageInput && imagePreview) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                    imagePreview.classList.add('active');
                };
                reader.readAsDataURL(file);
            }
        });
    }
});

// =========================================================
// LIKES
// =========================================================
function toggleLike(postId) {
    const btn = event.target.closest('.like-btn');
    const postCard = document.querySelector('[data-post-id="' + postId + '"]');
    const likesCountElement = postCard.querySelector('.post-stat-item:last-child');
    
    // Désactiver le bouton pendant la requête
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('post_id', postId);
    
    fetch('index.php?action=toggle_like', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Mettre à jour l'état du bouton
            if(data.liked) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
            
            // Mettre à jour le compteur
            if(likesCountElement) {
                const icon = likesCountElement.querySelector('i');
                likesCountElement.innerHTML = icon.outerHTML + ' ' + data.likes_count;
            }
        } else {
            alert('Erreur: ' + data.message);
        }
        btn.disabled = false;
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
        btn.disabled = false;
    });
}

// =========================================================
// RETWEETS
// =========================================================
function toggleRetweet(postId) {
    const btn = event.target.closest('.retweet-btn');
    const postCard = document.querySelector('[data-post-id="' + postId + '"]');
    const retweetsCountElement = postCard.querySelectorAll('.post-stat-item')[1];
    
    // Désactiver le bouton pendant la requête
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('post_id', postId);
    
    fetch('index.php?action=toggle_retweet', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Mettre à jour l'état du bouton
            if(data.retweeted) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
            
            // Mettre à jour le compteur
            if(retweetsCountElement) {
                const icon = retweetsCountElement.querySelector('i');
                retweetsCountElement.innerHTML = icon.outerHTML + ' ' + data.retweets_count;
            }
        } else {
            alert('Erreur: ' + data.message);
        }
        btn.disabled = false;
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
        btn.disabled = false;
    });
}

// =========================================================
// COMMENTAIRES
// =========================================================
function toggleComments(postId) {
    const commentsSection = document.getElementById('comments-' + postId);
    const commentsList = document.getElementById('comments-list-' + postId);
    
    if(commentsSection.style.display === 'none') {
        commentsSection.style.display = 'block';
        loadComments(postId);
    } else {
        commentsSection.style.display = 'none';
    }
}

function loadComments(postId) {
    const commentsList = document.getElementById('comments-list-' + postId);
    
    fetch('index.php?action=get_comments&post_id=' + postId)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                commentsList.innerHTML = '';
                
                if(data.comments.length === 0) {
                    commentsList.innerHTML = '<p style="color: var(--gray); padding: 20px; text-align: center;">Aucun commentaire pour le moment</p>';
                } else {
                    data.comments.forEach(function(comment) {
                        const commentHtml = createCommentHTML(comment);
                        commentsList.innerHTML += commentHtml;
                    });
                }
            } else {
                commentsList.innerHTML = '<p style="color: #dc3545; padding: 20px;">Erreur lors du chargement des commentaires</p>';
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            commentsList.innerHTML = '<p style="color: #dc3545; padding: 20px;">Une erreur est survenue</p>';
        });
}

function addComment(event, postId) {
    event.preventDefault();
    
    const form = event.target;
    const commentInput = form.querySelector('.comment-input');
    const commentText = commentInput.value.trim();
    
    if(!commentText) {
        return;
    }
    
    const formData = new FormData();
    formData.append('post_id', postId);
    formData.append('content', commentText);
    
    fetch('index.php?action=create_comment', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            commentInput.value = '';
            loadComments(postId);
            
            // Mettre à jour le compteur de commentaires
            const postCard = document.querySelector('[data-post-id="' + postId + '"]');
            const commentsCountElement = postCard.querySelectorAll('.post-stat-item')[0];
            if(commentsCountElement) {
                const currentCount = parseInt(commentsCountElement.textContent.trim()) || 0;
                const icon = commentsCountElement.querySelector('i');
                commentsCountElement.innerHTML = icon.outerHTML + ' ' + (currentCount + 1);
            }
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    });
}

function createCommentHTML(comment) {
    const timeAgo = getTimeAgo(comment.created_at);
    const initials = (comment.first_name.charAt(0) + comment.last_name.charAt(0)).toUpperCase();
    
    // Récupérer l'ID de l'utilisateur actuel depuis une variable globale ou un attribut data
    const currentUserId = window.currentUserId || (document.body.getAttribute('data-user-id') ? parseInt(document.body.getAttribute('data-user-id')) : null);
    const isOwner = currentUserId && comment.user_id == currentUserId;
    
    let avatarHtml = '';
    if(comment.profile_picture) {
        avatarHtml = '<img src="' + comment.profile_picture + '" alt="Avatar">';
    } else {
        avatarHtml = '<div class="avatar-circle" style="width: 40px; height: 40px; font-size: 0.9rem;">' + initials + '</div>';
    }
    
    let actionsHtml = '';
    if(isOwner) {
        actionsHtml = '<div class="comment-actions">' +
            '<button class="btn-icon-small edit-comment-btn" onclick="editComment(' + comment.id + ', \'' + escapeHtml(comment.content).replace(/'/g, "\\'") + '\')" title="Modifier">' +
            '<i class="fas fa-edit"></i>' +
            '</button>' +
            '<button class="btn-icon-small delete-comment-btn" onclick="deleteComment(' + comment.id + ')" title="Supprimer">' +
            '<i class="fas fa-trash"></i>' +
            '</button>' +
            '</div>';
    }
    
    return '<div class="comment-item" id="comment-' + comment.id + '">' +
        '<div class="comment-author-avatar">' + avatarHtml + '</div>' +
        '<div class="comment-content">' +
        '<div class="comment-header">' +
        '<div class="comment-author-name">' + comment.first_name + ' ' + comment.last_name + '</div>' +
        actionsHtml +
        '</div>' +
        '<div class="comment-text" id="comment-text-' + comment.id + '">' + escapeHtml(comment.content) + '</div>' +
        '<div class="comment-time">' + timeAgo + '</div>' +
        '</div>' +
        '</div>';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function getTimeAgo(datetime) {
    const now = new Date();
    const then = new Date(datetime);
    const diff = Math.floor((now - then) / 1000);
    
    if(diff < 60) {
        return "Il y a quelques secondes";
    } else if(diff < 3600) {
        return "Il y a " + Math.floor(diff / 60) + " minute(s)";
    } else if(diff < 86400) {
        return "Il y a " + Math.floor(diff / 3600) + " heure(s)";
    } else if(diff < 2592000) {
        return "Il y a " + Math.floor(diff / 86400) + " jour(s)";
    } else {
        const day = then.getDate();
        const month = then.getMonth() + 1;
        const year = then.getFullYear();
        return day + '/' + month + '/' + year;
    }
}

// =========================================================
// MODIFICATION DE COMMENTAIRE
// =========================================================
function editComment(commentId, currentContent) {
    const commentItem = document.getElementById('comment-' + commentId);
    const commentText = document.getElementById('comment-text-' + commentId);
    
    // Créer un formulaire d'édition
    const editForm = document.createElement('div');
    editForm.className = 'comment-edit-form';
    editForm.innerHTML = 
        '<textarea class="comment-edit-input" rows="2">' + currentContent + '</textarea>' +
        '<div class="comment-edit-actions">' +
        '<button class="btn btn-primary btn-sm" onclick="saveComment(' + commentId + ')">Enregistrer</button>' +
        '<button class="btn btn-secondary btn-sm" onclick="cancelEdit(' + commentId + ', \'' + escapeHtml(currentContent).replace(/'/g, "\\'") + '\')">Annuler</button>' +
        '</div>';
    
    // Remplacer le texte par le formulaire
    commentText.style.display = 'none';
    commentText.parentNode.insertBefore(editForm, commentText);
}

function saveComment(commentId) {
    const editForm = document.querySelector('#comment-' + commentId + ' .comment-edit-form');
    const textarea = editForm.querySelector('.comment-edit-input');
    const newContent = textarea.value.trim();
    
    if(!newContent) {
        alert('Le commentaire ne peut pas être vide');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', commentId);
    formData.append('content', newContent);
    
    fetch('index.php?action=update_comment', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Mettre à jour l'affichage
            const commentText = document.getElementById('comment-text-' + commentId);
            commentText.textContent = newContent;
            commentText.style.display = 'block';
            
            // Supprimer le formulaire d'édition
            const editForm = document.querySelector('#comment-' + commentId + ' .comment-edit-form');
            if(editForm) {
                editForm.remove();
            }
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    });
}

function cancelEdit(commentId, originalContent) {
    const commentText = document.getElementById('comment-text-' + commentId);
    const editForm = document.querySelector('#comment-' + commentId + ' .comment-edit-form');
    
    commentText.textContent = originalContent;
    commentText.style.display = 'block';
    if(editForm) {
        editForm.remove();
    }
}

function deleteComment(commentId) {
    if(!confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')) {
        return;
    }
    
    fetch('index.php?action=delete_comment&id=' + commentId)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // Supprimer l'élément du DOM
                const commentItem = document.getElementById('comment-' + commentId);
                if(commentItem) {
                    commentItem.remove();
                }
                
                // Mettre à jour le compteur de commentaires
                const postCard = commentItem ? commentItem.closest('.post-card') : null;
                if(postCard) {
                    const postId = postCard.getAttribute('data-post-id');
                    const commentsCountElement = postCard.querySelectorAll('.post-stat-item')[0];
                    if(commentsCountElement) {
                        const currentCount = parseInt(commentsCountElement.textContent.trim()) || 0;
                        const icon = commentsCountElement.querySelector('i');
                        commentsCountElement.innerHTML = icon.outerHTML + ' ' + Math.max(0, currentCount - 1);
                    }
                }
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Une erreur est survenue');
        });
}

// =========================================================
// FOLLOW
// =========================================================
function toggleFollow(userId) {
    const btn = event.target.closest('.follow-btn');
    
    // Désactiver le bouton pendant la requête
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('user_id', userId);
    
    fetch('index.php?action=toggle_follow', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Mettre à jour l'état du bouton
            if(data.following) {
                btn.classList.add('following');
                btn.innerHTML = '<i class="fas fa-user-check"></i> Ne plus suivre';
            } else {
                btn.classList.remove('following');
                btn.innerHTML = '<i class="fas fa-user-plus"></i> Suivre';
            }
            
            // Mettre à jour le compteur d'abonnés
            const followersStat = document.querySelector('.stat-item:nth-child(2) strong');
            if(followersStat) {
                followersStat.textContent = data.followers_count;
            }
        } else {
            alert('Erreur: ' + data.message);
        }
        btn.disabled = false;
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
        btn.disabled = false;
    });
}

// =========================================================
// SUPPRESSION DE POST
// =========================================================
function deletePost(postId) {
    if(!confirm('Êtes-vous sûr de vouloir supprimer cette publication ?')) {
        return;
    }
    
    window.location.href = 'index.php?action=delete_post&id=' + postId;
}

