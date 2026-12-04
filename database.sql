CREATE DATABASE IF NOT EXISTS recipe_share CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE recipe_share;

DROP TABLE IF EXISTS comments, ratings, favorites, recipes, categories, contact_messages, users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE recipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  ingredients TEXT NOT NULL,
  instructions TEXT NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE favorites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  recipe_id INT NOT NULL,
  UNIQUE KEY uq_fav (user_id, recipe_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

CREATE TABLE ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  recipe_id INT NOT NULL,
  stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rating (user_id, recipe_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  recipe_id INT NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (name) VALUES ('Breakfast'),('Lunch'),('Dinner'),('Dessert'),('Snacks');

-- Sample users: password for both is "password"
INSERT INTO users (name, email, password) VALUES
('Asha Verma','asha@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Rohan Mehta','rohan@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO recipes (user_id, category_id, title, description, ingredients, instructions) VALUES
(1,1,'Masala Poha','Light and flavourful flattened-rice breakfast.',
 '2 cups poha\n1 onion, chopped\n1 potato, diced\n1/2 tsp turmeric\n1 tsp mustard seeds\nCurry leaves\nLemon juice\nCoriander leaves\nSalt',
 'Rinse poha and drain.\nHeat oil, add mustard seeds and curry leaves.\nSaute onion and potato until soft.\nAdd turmeric, salt and poha; mix gently.\nCook 3 minutes, finish with lemon and coriander.'),
(2,1,'Veggie Omelette','Fluffy omelette packed with vegetables.',
 '3 eggs\n1/4 cup capsicum\n1/4 cup onion\n1 tomato\nSalt and pepper\n1 tbsp butter',
 'Whisk eggs with salt and pepper.\nMelt butter in a pan.\nSaute vegetables for 2 minutes.\nPour eggs over and cook until set.\nFold and serve hot.'),
(1,2,'Rajma Chawal','Comfort lunch of kidney bean curry with rice.',
 '1 cup rajma, soaked overnight\n2 onions\n2 tomatoes\n1 tbsp ginger-garlic paste\n1 tsp garam masala\n1 tsp chilli powder\nSalt\n2 cups cooked rice',
 'Pressure cook rajma until soft.\nFry onions, add ginger-garlic paste and tomatoes.\nAdd spices and cook to a thick masala.\nAdd rajma with water, simmer 15 minutes.\nServe over rice.'),
(2,3,'Paneer Butter Masala','Rich creamy tomato gravy with soft paneer.',
 '250g paneer\n3 tomatoes\n1 onion\n2 tbsp butter\n1/2 cup cream\n1 tsp kasuri methi\n1 tsp garam masala\nSalt',
 'Blend onion and tomatoes into a puree.\nCook puree in butter for 8 minutes.\nAdd spices, salt and cream.\nAdd paneer cubes and simmer 5 minutes.\nGarnish with kasuri methi.'),
(1,4,'Gulab Jamun','Soft milk-solid dumplings in sugar syrup.',
 '1 cup milk powder\n1/4 cup flour\n2 tbsp ghee\nMilk as needed\n1 cup sugar\n1 cup water\nCardamom\nOil for frying',
 'Make syrup with sugar, water and cardamom.\nKnead milk powder, flour, ghee and milk into soft dough.\nShape into small balls.\nFry on low heat until golden.\nSoak in warm syrup for 1 hour.'),
(2,5,'Masala Corn Chaat','Quick tangy street-style snack.',
 '2 cups boiled sweet corn\n1 tbsp butter\n1/2 tsp chaat masala\n1/2 tsp chilli powder\nLemon juice\nChopped onion\nCoriander',
 'Toss corn in butter for 2 minutes.\nAdd chaat masala, chilli powder and salt.\nMix in onion and coriander.\nSqueeze lemon and serve warm.');

INSERT INTO favorites (user_id, recipe_id) VALUES (1,2),(1,4),(2,1);

INSERT INTO ratings (user_id, recipe_id, stars) VALUES
(1,2,5),(2,1,5),(1,4,4),(2,3,5);

INSERT INTO comments (user_id, recipe_id, body) VALUES
(2,1,'Made this for breakfast today — super quick and tasty!'),
(1,2,'Added a little grated cheese on top and my family loved it.');
