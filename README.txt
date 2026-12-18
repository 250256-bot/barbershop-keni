BARBERSHOP — восстановленный проект

Состав:
index.php       главная, услуги, калькулятор, запись, Google login button
database.php    подключение к MySQL MAMP (root/root)
database.sql    создание БД и таблиц + начальные услуги
script.js       калькулятор, сохранение, запись, Firebase Google popup
auth.php        проверка Firebase ID token и создание PHP-сессии/пользователя
save.php        сохранение расчётов и заявок
admin.php       админ-панель (поменяйте YOUR_ADMIN_EMAIL@gmail.com)
logout.php      выход
style.css       оформление

УСТАНОВКА В MAMP:
1. Распакуйте папку barbershop в MAMP/htdocs/barbershop
2. Запустите MAMP: Start Servers.
3. Откройте phpMyAdmin (обычно http://localhost/phpMyAdmin/).
4. Импортируйте database.sql.
5. Откройте http://localhost/barbershop/

ПОРТЫ:
Если MAMP использует Apache 8888, откройте http://localhost:8888/barbershop/
Если MySQL-порт не стандартный, укажите его в database.php.

FIREBASE GOOGLE LOGIN:
1. Откройте Firebase Console → проект culinary-assistant-14837 → Project settings → General → Your apps.
2. Скопируйте полный firebaseConfig. В script.js вставьте apiKey, appId, measurementId. Тот же apiKey вставьте в auth.php вместо PASTE_YOUR_FIREBASE_API_KEY.
3. Authentication → Sign-in method → включите Google.
4. Authentication → Settings → Authorized domains: добавьте localhost.
5. Для входа используйте localhost или 127.0.0.1; не открывайте PHP-файл напрямую как file://.

АДМИН:
В admin.php замените YOUR_ADMIN_EMAIL@gmail.com на почту Google-аккаунта администратора.
После входа откройте http://localhost/barbershop/admin.php

ВАЖНО:
Это восстановленная рабочая версия с тем же набором функций и близким чёрно-золотым оформлением. Полные прежние исходники и полный Firebase API key не сохранились в доступной истории, поэтому Firebase config нужно вставить из вашей консоли. API key для Firebase Web App не является серверным паролем, но не публикуйте пароли MySQL и секреты.
