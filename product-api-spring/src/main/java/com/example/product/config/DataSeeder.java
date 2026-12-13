package com.example.product.config;

import com.example.product.model.Product;
import com.example.product.repository.ProductRepository;
import org.springframework.boot.CommandLineRunner;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;

import java.math.BigDecimal;
import java.util.List;

// Donnees de depart pour que GET /api/products ne soit jamais vide
@Configuration
public class DataSeeder {

    @Bean
    CommandLineRunner seedProducts(ProductRepository repository) {
        return args -> {
            if (repository.count() == 0) {
                repository.saveAll(List.of(
                        new Product("Souris sans fil", new BigDecimal("24.90")),
                        new Product("Ecran 27 pouces", new BigDecimal("229.00")),
                        new Product("Casque audio", new BigDecimal("59.99"))));
            }
        };
    }
}
