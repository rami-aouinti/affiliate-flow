FROM golang:1.24-alpine AS build
WORKDIR /src
COPY go.mod main.go ./
RUN go mod tidy && CGO_ENABLED=0 go build -trimpath -o /worker .
FROM alpine:3.22
RUN apk add --no-cache ca-certificates && adduser -D worker
COPY --from=build /worker /usr/local/bin/worker
USER worker
ENTRYPOINT ["/usr/local/bin/worker"]
