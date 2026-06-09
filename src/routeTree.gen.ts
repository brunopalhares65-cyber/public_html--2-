import { createRoute } from "@tanstack/react-router";
import { Route as rootRoute } from "./routes/__root";
import { HomePage } from "./routes/index";
import { RecargaPage } from "./routes/recarga";
import { SobrePage } from "./routes/sobre";
import { ContatoPage } from "./routes/contato";

const indexRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: "/",
  component: HomePage,
});

const recargaRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: "/recarga",
  component: RecargaPage,
});

const sobreRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: "/sobre",
  component: SobrePage,
});

const contatoRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: "/contato",
  component: ContatoPage,
});

export const routeTree = rootRoute.addChildren([
  indexRoute,
  recargaRoute,
  sobreRoute,
  contatoRoute,
]);
