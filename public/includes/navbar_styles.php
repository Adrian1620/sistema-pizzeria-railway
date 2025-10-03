<style>
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .menu-toggle {
            display: none;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 22px;
            cursor: pointer;
            margin-right: 10px;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .navbar a:hover {
            background-color: #575757;
            border-radius: 5px;
        }
        
        .nav-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .navbar-logo {
            display: flex;
            align-items: center;
        }
        
        .navbar-logo a {
            display: flex;
            align-items: center;
            padding: 0;
            transition: transform 0.3s ease;
        }
        
        .navbar-logo a:hover {
            background: none;
            transform: scale(1.05);
        }
        
        .logo-img {
            height: 45px;
            width: auto;
            object-fit: contain;
            filter: brightness(1.1) drop-shadow(0 2px 4px rgba(0,0,0,0.2));
            transition: all 0.3s ease;
        }
        
        .navbar-logo a:hover .logo-img {
            filter: brightness(1.2) drop-shadow(0 4px 8px rgba(0,0,0,0.3));
        }
        .menu-items { display: flex; align-items: center; gap: 4px; }
        
        .nav-right {
            display: flex;
            align-items: center;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
        }
        
        .user-name {
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .profile-link, .logout-link {
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            font-size: 18px;
        }
        
        .profile-link:hover, .logout-link:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }

        /* Responsive */
        @media (max-width: 900px) {
            .menu-items a { padding: 8px 10px; }
            .logo-img { height: 40px; }
        }
        @media (max-width: 720px) {
            .menu-toggle { display: inline-flex; }
            .menu-items {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: rgba(102,126,234,0.98);
                padding: 10px 12px;
                display: none;
                flex-direction: column;
                gap: 6px;
                box-shadow: 0 8px 16px rgba(0,0,0,0.15);
            }
            .menu-items.open { display: flex; }
            .navbar { flex-wrap: wrap; }
            .nav-left { width: 100%; }
            .nav-right { width: 100%; justify-content: flex-end; margin-top: 6px; }
            .logo-img { height: 35px; }
        }
</style>
