 
 
 const body = document.body;
  const themeToggleBtn = document.getElementById('themeToggle');

  const savedTheme = localStorage.getItem('theme');
  if (savedTheme === 'dark') {
    body.classList.add('dark');
    if(themeToggleBtn) themeToggleBtn.textContent = 'Light';
  }

  if(themeToggleBtn){
    themeToggleBtn.addEventListener('click', () => {
      body.classList.toggle('dark');
      const isDark = body.classList.contains('dark');
      themeToggleBtn.textContent = isDark ? 'Light' : 'Dark';
      localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
  }