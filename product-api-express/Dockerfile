# Image de l'API Express (Lab 11)
# Pas de "npm run build" : une app Express simple n'a pas d'etape de build.
FROM node:22-alpine

ENV NODE_ENV=production
WORKDIR /app

# dependances de production seulement (--only=production est obsolete)
COPY package.json package-lock.json ./
RUN npm ci --omit=dev && npm cache clean --force

# code source (voir .dockerignore pour ce qui est exclu)
COPY --chown=node:node app.js server.js openapi.yaml ./
COPY --chown=node:node src ./src

# utilisateur non root fourni par l'image officielle
USER node

EXPOSE 3000

# node:alpine n'a pas curl : on utilise wget de busybox
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=5 \
  CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:3000/health"]

# vrai point d'entree du projet (et pas src/index.js)
CMD ["node", "server.js"]
