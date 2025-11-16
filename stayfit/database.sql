-- StayFit minimal schema (10 tables)
CREATE DATABASE IF NOT EXISTS stayfit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stayfit;

-- 1. Users
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  age INT DEFAULT NULL,
  gender VARCHAR(10) DEFAULT NULL,
  height DECIMAL(5,2) DEFAULT NULL,
  weight DECIMAL(5,2) DEFAULT NULL,
  goal VARCHAR(50) DEFAULT NULL,
  dietary_pref VARCHAR(50) DEFAULT NULL,
  plan INT DEFAULT NULL,
  plan_expiry DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Admins
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Foods
CREATE TABLE IF NOT EXISTS foods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  calories INT NOT NULL,
  protein DECIMAL(5,2) NOT NULL DEFAULT 0,
  carbs DECIMAL(5,2) NOT NULL DEFAULT 0,
  fat DECIMAL(5,2) NOT NULL DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Food Logs
CREATE TABLE IF NOT EXISTS food_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snacks') NOT NULL,
  quantity DECIMAL(6,2) NOT NULL,
  date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_food_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_food_logs_food FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Exercises
CREATE TABLE IF NOT EXISTS exercises (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  calories_per_min INT NOT NULL,
  video_url VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Workout Logs
CREATE TABLE IF NOT EXISTS workout_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  exercise_id INT NOT NULL,
  duration INT NOT NULL,
  date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_workout_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_workout_logs_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Nutritionists
CREATE TABLE IF NOT EXISTS nutritionists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  photo VARCHAR(255) DEFAULT NULL,
  specialization VARCHAR(100) NOT NULL,
  fee DECIMAL(8,2) NOT NULL,
  rating DECIMAL(3,2) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Subscriptions
CREATE TABLE IF NOT EXISTS subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  features TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Payments
CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plan_id INT NOT NULL,
  amount DECIMAL(8,2) NOT NULL,
  method ENUM('upi','card') NOT NULL,
  status ENUM('pending','success','failed') DEFAULT 'pending',
  date DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id) REFERENCES subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Support
CREATE TABLE IF NOT EXISTS support (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('open','closed') DEFAULT 'open',
  date DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample admin (password will be hashed when created via UI; this is only a placeholder)
INSERT INTO admins (email, password) VALUES
('admin@stayfit.com', 'admin123');

-- Sample subscriptions (3 plans)
INSERT INTO subscriptions (name, price, features) VALUES
('Free Trial', 0.00, '7 days access,Basic tracking,Limited foods'),
('Basic', 299.00, 'Food & workout logs,Weekly summary,Email support'),
('Premium', 599.00, 'Everything in Basic,Advanced analytics,Priority support');

-- Sample foods (20)
INSERT INTO foods (name, category, calories, protein, carbs, fat, image) VALUES
('Oatmeal', 'vegetarian', 150, 5.0, 27.0, 3.0, NULL),
('Brown Rice (1 cup)', 'vegetarian', 216, 5.0, 45.0, 1.8, NULL),
('Grilled Chicken Breast', 'non_vegetarian', 165, 31.0, 0.0, 3.6, NULL),
('Boiled Egg', 'non_vegetarian', 78, 6.0, 0.6, 5.0, NULL),
('Banana (medium)', 'vegetarian', 105, 1.3, 27.0, 0.3, NULL),
('Apple (medium)', 'vegetarian', 95, 0.5, 25.0, 0.3, NULL),
('Almonds (10 pcs)', 'vegetarian', 70, 2.6, 2.5, 6.1, NULL),
('Greek Yogurt (100g)', 'vegetarian', 59, 10.0, 3.6, 0.4, NULL),
('Paneer (50g)', 'vegetarian', 130, 8.0, 3.0, 10.0, NULL),
('Mixed Salad Bowl', 'vegetarian', 80, 3.0, 12.0, 2.0, NULL),
('Protein Shake (1 scoop)', 'vegetarian', 120, 24.0, 3.0, 1.5, NULL),
('Whole Wheat Bread (2 slices)', 'vegetarian', 140, 6.0, 24.0, 2.0, NULL),
('Peanut Butter (1 tbsp)', 'vegetarian', 94, 3.5, 3.0, 8.0, NULL),
('Idli (2 pcs)', 'vegetarian', 120, 4.0, 24.0, 1.0, NULL),
('Plain Dosa', 'vegetarian', 150, 3.0, 28.0, 3.0, NULL),
('Upma (1 bowl)', 'vegetarian', 200, 5.0, 32.0, 6.0, NULL),
('Fish Curry (100g)', 'non_vegetarian', 180, 18.0, 6.0, 9.0, NULL),
('Dal (1 bowl)', 'vegetarian', 180, 11.0, 26.0, 3.0, NULL),
('Chapati (1 pc)', 'vegetarian', 80, 3.0, 15.0, 1.5, NULL),
('Toned Milk (1 glass)', 'vegetarian', 90, 6.0, 12.0, 3.0, NULL);

-- Sample exercises (15)
INSERT INTO exercises (name, category, calories_per_min, video_url) VALUES
('Walking (brisk)', 'cardio', 4, 'https://www.youtube.com/watch?v=walking'),
('Running (moderate)', 'cardio', 10, 'https://www.youtube.com/watch?v=running'),
('Cycling', 'cardio', 8, 'https://www.youtube.com/watch?v=cycling'),
('Jump Rope', 'cardio', 12, 'https://www.youtube.com/watch?v=jumprope'),
('Bodyweight Squats', 'strength', 6, 'https://www.youtube.com/watch?v=squats'),
('Push Ups', 'strength', 7, 'https://www.youtube.com/watch?v=pushups'),
('Lunges', 'strength', 6, 'https://www.youtube.com/watch?v=lunges'),
('Plank', 'strength', 4, 'https://www.youtube.com/watch?v=plank'),
('Yoga (Hatha)', 'flexibility', 3, 'https://www.youtube.com/watch?v=yoga'),
('Surya Namaskar', 'flexibility', 5, 'https://www.youtube.com/watch?v=suryanamaskar'),
('Jumping Jacks', 'cardio', 9, 'https://www.youtube.com/watch?v=jumpingjacks'),
('Burpees', 'cardio', 12, 'https://www.youtube.com/watch?v=burpees'),
('Mountain Climbers', 'cardio', 10, 'https://www.youtube.com/watch?v=mountainclimbers'),
('Sit Ups', 'strength', 5, 'https://www.youtube.com/watch?v=situps'),
('Resistance Band Rows', 'strength', 6, 'https://www.youtube.com/watch?v=rows');
