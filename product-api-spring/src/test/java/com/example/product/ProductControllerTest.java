package com.example.product;

import com.example.product.model.Product;
import com.example.product.repository.ProductRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.http.MediaType;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.test.web.servlet.MockMvc;

import java.math.BigDecimal;

import static org.hamcrest.Matchers.greaterThanOrEqualTo;
import static org.hamcrest.Matchers.hasSize;
import static org.hamcrest.Matchers.notNullValue;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.delete;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.patch;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.put;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

@SpringBootTest
@AutoConfigureMockMvc
@ActiveProfiles("test")
class ProductControllerTest {

    private static final String AUTH = "Bearer test-key";

    @Autowired
    private MockMvc mvc;

    @Autowired
    private ProductRepository repository;

    private Long existingId;

    // on ne suppose pas que des donnees existent : on les cree avant chaque test
    @BeforeEach
    void setUp() {
        repository.deleteAll();
        existingId = repository.save(new Product("Clavier", new BigDecimal("49.90"))).getId();
        repository.save(new Product("Souris", new BigDecimal("19.90")));
    }

    @Test
    void listReturnsPlainArray() throws Exception {
        mvc.perform(get("/api/products").header("Authorization", AUTH))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$", hasSize(2)))
                .andExpect(jsonPath("$[0].name").value("Clavier"))
                .andExpect(jsonPath("$[0].price").value(49.90));
    }

    @Test
    void createReturns201WithId() throws Exception {
        mvc.perform(post("/api/products").header("Authorization", AUTH)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content("{\"name\":\"Ecran\",\"price\":199.99}"))
                .andExpect(status().isCreated())
                .andExpect(jsonPath("$.id", notNullValue()))
                .andExpect(jsonPath("$.name").value("Ecran"));
    }

    @Test
    void createInvalidReturns400() throws Exception {
        mvc.perform(post("/api/products").header("Authorization", AUTH)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content("{\"name\":\"\",\"price\":-5}"))
                .andExpect(status().isBadRequest())
                .andExpect(jsonPath("$.message").value("Validation failed"))
                .andExpect(jsonPath("$.errors.name", notNullValue()))
                .andExpect(jsonPath("$.errors.price", notNullValue()));
    }

    @Test
    void getUnknownReturns404() throws Exception {
        mvc.perform(get("/api/products/999999").header("Authorization", AUTH))
                .andExpect(status().isNotFound())
                .andExpect(jsonPath("$.message", notNullValue()));
    }

    @Test
    void updateAndPatchPrice() throws Exception {
        mvc.perform(put("/api/products/" + existingId).header("Authorization", AUTH)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content("{\"name\":\"Clavier RGB\",\"price\":59.90}"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.name").value("Clavier RGB"));
        mvc.perform(patch("/api/products/" + existingId + "/price").header("Authorization", AUTH)
                        .contentType(MediaType.APPLICATION_JSON)
                        .content("{\"price\":39.5}"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.price").value(39.5));
    }

    @Test
    void deleteReturns204Then404() throws Exception {
        mvc.perform(delete("/api/products/" + existingId).header("Authorization", AUTH))
                .andExpect(status().isNoContent());
        mvc.perform(get("/api/products/" + existingId).header("Authorization", AUTH))
                .andExpect(status().isNotFound());
    }

    @Test
    void missingOrWrongKeyReturns401() throws Exception {
        mvc.perform(get("/api/products")).andExpect(status().isUnauthorized());
        mvc.perform(get("/api/products").header("Authorization", "Bearer wrong"))
                .andExpect(status().isUnauthorized())
                .andExpect(jsonPath("$.status").value(401));
    }

    @Test
    void healthAndDocsArePublic() throws Exception {
        mvc.perform(get("/health")).andExpect(status().isOk()).andExpect(jsonPath("$.status").value("UP"));
        mvc.perform(get("/v3/api-docs")).andExpect(status().isOk())
                .andExpect(jsonPath("$.paths.length()", greaterThanOrEqualTo(1)));
    }
}
