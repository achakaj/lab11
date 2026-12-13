package com.example.product.config;

import io.swagger.v3.oas.annotations.enums.SecuritySchemeType;
import io.swagger.v3.oas.annotations.security.SecurityScheme;
import io.swagger.v3.oas.models.OpenAPI;
import io.swagger.v3.oas.models.info.Info;
import io.swagger.v3.oas.models.servers.Server;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;

import java.util.List;

// Metadonnees de la spec OpenAPI + schema de securite Bearer (exercice 2)
@Configuration
@SecurityScheme(name = "bearerAuth", type = SecuritySchemeType.HTTP, scheme = "bearer",
        description = "Cle API passee dans Authorization: Bearer <API_KEY>")
public class OpenApiConfig {

    @Bean
    public OpenAPI productOpenApi() {
        return new OpenAPI()
                .info(new Info()
                        .title("Product API - Spring Boot")
                        .version("1.0")
                        .description("API REST de gestion de produits (CRUD + PATCH du prix). "
                                + "Les routes /api/** demandent une cle API, /health est public."))
                .servers(List.of(
                        new Server().url("http://localhost:8080").description("dev"),
                        new Server().url("http://localhost:8081").description("docker")));
    }
}
