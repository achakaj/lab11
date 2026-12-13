package com.example.product.web;

import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.responses.ApiResponse;
import io.swagger.v3.oas.annotations.tags.Tag;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RestController;

import java.util.Map;

// Endpoint public utilise par le HEALTHCHECK Docker et par Postman
@RestController
@Tag(name = "Health", description = "Etat du service (public)")
public class HealthController {

    @GetMapping("/health")
    @Operation(summary = "Etat de l'API", description = "Public, sans cle API", operationId = "health")
    @ApiResponse(responseCode = "200", description = "API disponible")
    public Map<String, String> health() {
        return Map.of("status", "UP");
    }
}
