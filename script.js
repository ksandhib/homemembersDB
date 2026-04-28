const API = {
  session: 'api/session.php',
  login: 'api/login.php',
  logout: 'api/logout.php',
  upload: 'api/upload.php',
  artworks: 'api/get_artworks.php',
  categories: 'api/get_categories.php',
  createCategory: 'api/create_category.php',
  updateCategory: 'api/update_category.php',
  deleteCategory: 'api/delete_category.php',
  deleteArtwork: 'api/delete.php',
  downloadCategory: 'api/download_category.php',
  downloadAll: 'api/download_all.php'
};

let categories = [];
let activeCategoryId = 'all';

function isLoggedIn() {
  return document.getElementById('appPage') && !document.getElementById('appPage').classList.contains('hidden');
}

function fetchOptions(options = {}) {
  return { credentials: 'same-origin', ...options };
}

async function apiFetch(url, options = {}) {
  const response = await fetch(url, fetchOptions(options));
  if (response.status === 401 && !String(url).includes('login.php') && !String(url).includes('session.php')) {
    showLoginPage();
  }
  return response;
}

function showLoginPage() {
  categories = [];
  activeCategoryId = 'all';
  document.getElementById('appPage').classList.add('hidden');
  document.getElementById('loginPage').classList.remove('hidden');
  document.getElementById('password').value = '';
}

async function showAppPage() {
  document.getElementById('loginPage').classList.add('hidden');
  document.getElementById('appPage').classList.remove('hidden');
  await loadCategories();
  showSection('dashboard');
}

function setLoading(buttonId, isLoading) {
  const btn = document.getElementById(buttonId);
  if (!btn) return;
  const text = btn.querySelector('.btn-text');
  const loader = btn.querySelector('.btn-loader');

  btn.disabled = isLoading;
  if (text) text.classList.toggle('hidden', isLoading);
  if (loader) loader.classList.toggle('hidden', !isLoading);
}

function setMessage(elementId, message, isSuccess = false) {
  const messageEl = document.getElementById(elementId);
  if (!messageEl) return;
  messageEl.innerText = message;
  messageEl.classList.toggle('success', isSuccess);
}

function showSection(sectionId) {
  document.querySelectorAll('.page-section').forEach(section => section.classList.add('hidden'));
  document.getElementById(sectionId).classList.remove('hidden');

  const titles = {
    dashboard: 'Dashboard',
    upload: 'Upload Files',
    gallery: 'Gallery',
    categories: 'Categories',
    backup: 'All Backup'
  };
  document.getElementById('pageTitle').innerText = titles[sectionId] || sectionId;

  document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
  const activeBtn = document.querySelector(`button[onclick="showSection('${sectionId}')"]`);
  if (activeBtn) activeBtn.classList.add('active');

  if (sectionId === 'dashboard') loadDashboard();
  if (sectionId === 'upload') loadCategories();
  if (sectionId === 'gallery') loadGallery();
  if (sectionId === 'categories') loadCategoryManager();
  if (sectionId === 'backup') loadBackupPage();
}

async function login() {
  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value.trim();

  if (!username || !password) {
    setMessage('loginMessage', 'Please enter both username and password');
    return;
  }

  setMessage('loginMessage', '');
  setLoading('loginBtn', true);

  try {
    const response = await apiFetch(API.login, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password })
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      setMessage('loginMessage', data.message || 'Login failed');
      return;
    }

    await showAppPage();
  } catch (error) {
    console.error('Login error:', error);
    setMessage('loginMessage', 'Login failed. Check PHP/MySQL setup on the server.');
  } finally {
    setLoading('loginBtn', false);
  }
}

async function logout() {
  try {
    await apiFetch(API.logout);
  } catch (error) {
    console.error('Logout error:', error);
  }

  showLoginPage();
  document.getElementById('username').value = '';
  setMessage('loginMessage', '');
}

async function loadCategories() {
  try {
    const response = await apiFetch(API.categories);
    if (!response.ok) throw new Error('Failed to load categories');

    categories = await response.json();
    renderCategorySelect();
    renderCategoryFilters();
    return categories;
  } catch (error) {
    console.error('Categories error:', error);
    categories = [];
    renderCategorySelect();
    renderCategoryFilters();
    return [];
  }
}

function renderCategorySelect() {
  const select = document.getElementById('categorySelect');
  if (!select) return;

  const currentValue = select.value;
  select.innerHTML = '<option value="">Select Category</option>';
  categories.forEach(category => {
    const option = document.createElement('option');
    option.value = category.id;
    option.textContent = category.name;
    select.appendChild(option);
  });

  if (categories.some(category => String(category.id) === currentValue)) {
    select.value = currentValue;
  }
}

function renderCategoryFilters() {
  const container = document.getElementById('categoryFilters');
  if (!container) return;

  const chips = [
    `<button class="category-chip ${activeCategoryId === 'all' ? 'active' : ''}" onclick="setCategoryFilter('all')">All</button>`,
    ...categories.map(category => `
      <button class="category-chip ${String(activeCategoryId) === String(category.id) ? 'active' : ''}" onclick="setCategoryFilter('${category.id}')">
        ${escapeHtml(category.name)}
      </button>
    `)
  ];

  container.innerHTML = chips.join('');
}

async function setCategoryFilter(categoryId) {
  activeCategoryId = categoryId;
  renderCategoryFilters();
  await loadGallery();
}

async function quickCreateCategory() {
  const name = prompt('Enter new category name');
  if (!name || !name.trim()) return;

  const category = await createCategoryByName(name.trim(), 'uploadMessage');
  if (category) {
    await loadCategories();
    document.getElementById('categorySelect').value = category.id;
  }
}

async function createCategory() {
  const input = document.getElementById('newCategoryName');
  const name = input.value.trim();

  if (!name) {
    setMessage('categoryMessage', 'Category name is required');
    return;
  }

  const category = await createCategoryByName(name, 'categoryMessage');
  if (category) {
    input.value = '';
    await loadCategoryManager();
  }
}

async function createCategoryByName(name, messageId) {
  try {
    const response = await apiFetch(API.createCategory, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name })
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      setMessage(messageId, data.message || 'Unable to create category');
      return null;
    }

    setMessage(messageId, data.message || 'Category created successfully', true);
    return data.category;
  } catch (error) {
    console.error('Create category error:', error);
    setMessage(messageId, 'Unable to create category');
    return null;
  }
}

async function loadCategoryManager() {
  await loadCategories();
  renderCategoryList();
}

function renderCategoryList() {
  const container = document.getElementById('categoryList');
  if (!container) return;

  if (categories.length === 0) {
    container.innerHTML = '<p class="loading-text">No categories found</p>';
    return;
  }

  container.innerHTML = categories.map(category => `
    <div class="category-row">
      <div>
        <input id="categoryName-${category.id}" value="${escapeAttribute(category.name)}" />
        <div class="category-meta">${category.media_count || 0} file${Number(category.media_count) === 1 ? '' : 's'}</div>
      </div>
      <button onclick="renameCategory(${category.id})">Rename</button>
      <button class="delete-category-btn" onclick="deleteCategory(${category.id})">Delete</button>
    </div>
  `).join('');
}

async function renameCategory(categoryId) {
  const input = document.getElementById(`categoryName-${categoryId}`);
  const name = input.value.trim();

  if (!name) {
    setMessage('categoryMessage', 'Category name is required');
    return;
  }

  try {
    const response = await apiFetch(API.updateCategory, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: categoryId, name })
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      setMessage('categoryMessage', data.message || 'Unable to rename category');
      return;
    }

    setMessage('categoryMessage', data.message || 'Category renamed successfully', true);
    await loadCategoryManager();
    if (activeCategoryId !== 'all') await loadGallery();
  } catch (error) {
    console.error('Rename category error:', error);
    setMessage('categoryMessage', 'Unable to rename category');
  }
}

async function deleteCategory(categoryId) {
  const category = categories.find(item => Number(item.id) === Number(categoryId));
  if (!confirm(`Delete category "${category ? category.name : categoryId}"? This only works when no files exist inside it.`)) {
    return;
  }

  try {
    const response = await apiFetch(API.deleteCategory, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: categoryId })
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      setMessage('categoryMessage', data.message || 'Unable to delete category');
      return;
    }

    if (String(activeCategoryId) === String(categoryId)) activeCategoryId = 'all';
    setMessage('categoryMessage', data.message || 'Category deleted successfully', true);
    await loadCategoryManager();
    await loadGallery();
  } catch (error) {
    console.error('Delete category error:', error);
    setMessage('categoryMessage', 'Unable to delete category');
  }
}

async function loadDashboard() {
  const data = await loadDashboardData();
  renderStats(data);
  renderRecentUploads(data.recentUploads || []);
}

async function loadDashboardData() {
  try {
    const response = await apiFetch(`${API.artworks}?stats=1`);
    if (!response.ok) throw new Error('Failed to load stats');

    return await response.json();
  } catch (error) {
    console.error('Dashboard error:', error);
    return { totalArtworks: 0, recentUploads: [] };
  }
}

function renderStats(data) {
  document.getElementById('totalArtworks').innerText = data.totalArtworks || 0;
}

async function loadStats() {
  const data = await loadDashboardData();
  renderStats(data);
}

function renderRecentUploads(recent) {
  const container = document.getElementById('recentUploads');
  if (!container) return;

  if (recent.length === 0) {
    container.innerHTML = `
      <div class="empty-state">
        <div class="empty-state-icon">&#128193;</div>
        <p>No files uploaded yet</p>
      </div>
    `;
    return;
  }

  container.innerHTML = recent.map(artwork => `
    <div class="recent-item">
      ${renderMedia(artwork, 'recent')}
      <p>${escapeHtml(artwork.title)}</p>
    </div>
  `).join('');
}

async function uploadFile() {
  const fileInput = document.getElementById('fileInput');
  const titleInput = document.getElementById('artworkTitle');
  const descInput = document.getElementById('artworkDescription');
  const categorySelect = document.getElementById('categorySelect');

  const title = titleInput.value.trim();
  const description = descInput.value.trim();
  const categoryId = categorySelect.value;
  const files = Array.from(fileInput.files);

  if (!categoryId) {
    setMessage('uploadMessage', 'Please select a category');
    return;
  }
  if (!title) {
    setMessage('uploadMessage', 'Please enter a title');
    return;
  }
  if (files.length === 0) {
    setMessage('uploadMessage', 'Please select at least one file');
    return;
  }

  const formData = new FormData();
  formData.append('category_id', categoryId);
  formData.append('title', title);
  formData.append('description', description);
  files.forEach(file => formData.append('files[]', file));

  setMessage('uploadMessage', '');
  setLoading('uploadBtn', true);

  try {
    const response = await apiFetch(API.upload, {
      method: 'POST',
      body: formData
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      setMessage('uploadMessage', data.message || 'Upload failed');
      return;
    }

    setMessage('uploadMessage', data.message || 'Upload successful', true);
    titleInput.value = '';
    descInput.value = '';
    fileInput.value = '';

    await loadCategories();
    await loadStats();
  } catch (error) {
    console.error('Upload error:', error);
    setMessage('uploadMessage', 'Upload failed. Check PHP upload limits and MySQL connection.');
  } finally {
    setLoading('uploadBtn', false);
  }
}

async function loadGallery() {
  const grid = document.getElementById('galleryGrid');
  if (!grid) return;

  grid.innerHTML = '<p class="loading-text">Loading gallery...</p>';
  await loadCategories();

  try {
    const url = activeCategoryId === 'all'
      ? API.artworks
      : `${API.artworks}?category_id=${encodeURIComponent(activeCategoryId)}`;

    const response = await apiFetch(url);
    if (!response.ok) throw new Error('Failed to load gallery');

    const artworks = await response.json();
    if (!Array.isArray(artworks) || artworks.length === 0) {
      grid.innerHTML = `
        <div class="empty-state">
          <div class="empty-state-icon">&#128193;</div>
          <p>No files in this category yet</p>
          <p>Choose a folder and upload your first files.</p>
        </div>
      `;
      return;
    }

    grid.innerHTML = artworks.map(artwork => {
      const date = new Date(artwork.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });

      return `
        <div class="gallery-card">
          ${renderMedia(artwork, 'gallery')}
          <div class="gallery-info">
            <span class="category-badge">&#128193; ${escapeHtml(artwork.category_name || artwork.category || 'Uncategorized')}</span>
            <h4>${escapeHtml(artwork.title)}</h4>
            <p>${escapeHtml(artwork.description || 'No description')}</p>
            <span class="date">&#128197; ${date}</span>
            <div class="gallery-actions">
              <a class="download-link" href="${escapeAttribute(getMediaUrl(artwork))}" download>&#11015;&#65039; Download</a>
              <button onclick="deleteArtwork(${artwork.id})">&#128465;&#65039; Delete</button>
            </div>
          </div>
        </div>
      `;
    }).join('');
  } catch (error) {
    console.error('Gallery error:', error);
    grid.innerHTML = '<p class="loading-text">Unable to load gallery. Please check PHP/MySQL setup.</p>';
  }
}

async function deleteArtwork(id) {
  if (!confirm('Are you sure you want to delete this file?')) return;

  try {
    const response = await apiFetch(`${API.deleteArtwork}?id=${encodeURIComponent(id)}`, {
      method: 'DELETE'
    });

    const data = await response.json();
    if (!response.ok || data.status === 'error') {
      alert(data.message || 'Delete failed');
      return;
    }

    await loadGallery();
    await loadStats();
    await loadCategories();
  } catch (error) {
    console.error('Delete error:', error);
    alert('Delete failed. Please check PHP/MySQL setup.');
  }
}

async function loadBackupPage() {
  await loadCategories();
  renderBackupList();
}

function renderBackupList() {
  const container = document.getElementById('backupCategoryList');
  if (!container) return;

  if (categories.length === 0) {
    container.innerHTML = '<p class="loading-text">No categories found</p>';
    return;
  }

  container.innerHTML = categories.map(category => `
    <div class="backup-row">
      <div>
        <strong>${escapeHtml(category.name)}</strong>
        <div class="category-meta">${category.media_count || 0} file${Number(category.media_count) === 1 ? '' : 's'}</div>
      </div>
      <button onclick="downloadCategoryBackup(${category.id})" id="downloadCategory-${category.id}">
        <span class="btn-text">&#128230; Download</span>
        <span class="btn-loader hidden"></span>
      </button>
    </div>
  `).join('');
}

async function downloadCategoryBackup(categoryId) {
  const category = categories.find(item => Number(item.id) === Number(categoryId));
  await downloadBackup(
    `${API.downloadCategory}?id=${encodeURIComponent(categoryId)}`,
    `downloadCategory-${categoryId}`,
    `${category ? category.name : 'Category'} backup downloaded`
  );
}

async function downloadAllBackups() {
  await downloadBackup(API.downloadAll, 'downloadAllBtn', 'All category backups downloaded');
}

async function downloadBackup(url, buttonId, successMessage) {
  setMessage('backupMessage', '');
  setLoading(buttonId, true);

  try {
    const response = await apiFetch(url);
    if (!response.ok) {
      let message = 'Backup download failed';
      try {
        const data = await response.json();
        message = data.message || message;
      } catch (error) {
        // ZIP errors can arrive as non-JSON responses.
      }
      setMessage('backupMessage', message);
      return;
    }

    const blob = await response.blob();
    const fileName = getDownloadFileName(response) || 'backup.zip';
    saveBlob(blob, fileName);
    setMessage('backupMessage', successMessage, true);
  } catch (error) {
    console.error('Backup download error:', error);
    setMessage('backupMessage', 'Backup download failed. Check that PHP ZipArchive is enabled.');
  } finally {
    setLoading(buttonId, false);
  }
}

function getDownloadFileName(response) {
  const disposition = response.headers.get('Content-Disposition') || '';
  const match = disposition.match(/filename="?([^"]+)"?/i);
  return match ? match[1] : '';
}

function saveBlob(blob, fileName) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = fileName;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

function getMediaUrl(artwork) {
  return artwork.filename || artwork.image || '';
}

function renderMedia(artwork, context) {
  const mediaUrl = getMediaUrl(artwork);
  const safeMediaUrl = escapeAttribute(mediaUrl);
  const safeTitle = escapeHtml(artwork.title);
  const type = String(artwork.file_type || artwork.media_type || artwork.type || '').toLowerCase();

  if (isVideoType(type)) {
    return `
      <video ${context === 'gallery' ? 'controls' : 'muted'} preload="metadata">
        <source src="${safeMediaUrl}">
        Your browser does not support the video tag.
      </video>
    `;
  }

  if (isImageType(type)) {
    return `<img src="${safeMediaUrl}" alt="${safeTitle}" loading="lazy">`;
  }

  return `
    <div class="file-preview">
      <div class="file-icon">${getFileIcon(type)}</div>
      <strong>${safeTitle}</strong>
      <span>${escapeHtml(getFileTypeLabel(type))}</span>
      <a href="${safeMediaUrl}" download>Download file</a>
    </div>
  `;
}

function isImageType(type) {
  return type === 'image' || type.startsWith('image/');
}

function isVideoType(type) {
  return type === 'video' || type.startsWith('video/');
}

function getFileTypeLabel(type) {
  if (!type) return 'File';
  if (type.includes('/')) return type;
  return type.toUpperCase();
}

function getFileIcon(type) {
  if (type.includes('pdf')) return '&#128196;';
  if (type.includes('word') || type.includes('document')) return '&#128196;';
  if (type.includes('excel') || type.includes('spreadsheet')) return '&#128202;';
  if (type.includes('zip') || type.includes('compressed')) return '&#128230;';
  if (type.includes('audio')) return '&#127925;';
  return '&#128196;';
}

function escapeHtml(text) {
  if (!text) return '';
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function escapeAttribute(text) {
  return escapeHtml(text).replace(/"/g, '&quot;');
}

async function initializeApp() {
  try {
    const response = await apiFetch(API.session);
    if (response.ok) {
      await showAppPage();
      return;
    }
  } catch (error) {
    console.error('Session check error:', error);
  }
  showLoginPage();
}

initializeApp();
