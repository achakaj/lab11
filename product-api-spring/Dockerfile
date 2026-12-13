# syntax=docker/dockerfile:1
# Image de l'API Spring Boot (Lab 11), build multi-stage.

# ---- Etape 1 : compilation avec le wrapper Maven ----
FROM eclipse-temurin:21-jdk-alpine AS build
WORKDIR /src
# d'abord le wrapper et le pom pour profiter du cache des couches
COPY .mvn .mvn
COPY mvnw pom.xml ./
# mvnw peut perdre son bit x ou avoir des fins de ligne CRLF sous Windows
RUN sed -i 's/\r$//' mvnw && chmod +x mvnw
COPY src src
# les tests tournent dans la CI (./mvnw test), pas dans le build de l'image
RUN --mount=type=cache,target=/root/.m2 ./mvnw -B -q package -DskipTests
# on ne depend pas du nom exact du jar (target/*.jar)
RUN cp target/*.jar app.jar \
 && java -Djarmode=tools -jar app.jar extract --layers --launcher --destination extracted \
 && mkdir -p extracted/snapshot-dependencies

# ---- Variante optionnelle : JRE reduit avec jlink (docker build --target jlink) ----
FROM eclipse-temurin:21-jdk-alpine AS jre-builder
RUN jlink --add-modules java.base,java.compiler,java.desktop,java.instrument,java.management,java.naming,java.net.http,java.prefs,java.rmi,java.scripting,java.security.jgss,java.security.sasl,java.sql,java.xml,jdk.crypto.ec,jdk.management,jdk.net,jdk.unsupported,jdk.zipfs \
      --strip-debug --no-man-pages --no-header-files --compress=zip-9 --output /jre

FROM alpine:3.22 AS jlink
ENV JAVA_HOME=/opt/jre PATH="/opt/jre/bin:${PATH}"
COPY --from=jre-builder /jre /opt/jre
RUN addgroup -S app && adduser -S app -G app
WORKDIR /app
COPY --from=build --chown=app:app /src/extracted/dependencies/ ./
COPY --from=build --chown=app:app /src/extracted/spring-boot-loader/ ./
COPY --from=build --chown=app:app /src/extracted/snapshot-dependencies/ ./
COPY --from=build --chown=app:app /src/extracted/application/ ./
USER app
EXPOSE 8080
HEALTHCHECK --interval=10s --timeout=3s --start-period=60s --retries=5 \
  CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:8080/health"]
ENV SPRING_PROFILES_ACTIVE=prod
ENTRYPOINT ["java", "-XX:MaxRAMPercentage=75", "org.springframework.boot.loader.launch.JarLauncher"]

# ---- Etape finale (par defaut) : JRE Temurin alpine ----
FROM eclipse-temurin:21-jre-alpine AS runtime
# utilisateur non root
RUN addgroup -S app && adduser -S app -G app
WORKDIR /app
# jar en couches : les dependances changent rarement, le code souvent
COPY --from=build --chown=app:app /src/extracted/dependencies/ ./
COPY --from=build --chown=app:app /src/extracted/spring-boot-loader/ ./
COPY --from=build --chown=app:app /src/extracted/snapshot-dependencies/ ./
COPY --from=build --chown=app:app /src/extracted/application/ ./
USER app
ENV SPRING_PROFILES_ACTIVE=prod
EXPOSE 8080
# alpine n'a pas curl : wget de busybox sur /health
HEALTHCHECK --interval=10s --timeout=3s --start-period=60s --retries=5 \
  CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:8080/health"]
ENTRYPOINT ["java", "-XX:MaxRAMPercentage=75", "org.springframework.boot.loader.launch.JarLauncher"]
