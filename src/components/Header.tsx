import { Link, useLocation } from "@tanstack/react-router";
import { Search, Menu } from "lucide-react";
import { useState } from "react";

export function Header() {
  const [mobileOpen, setMobileOpen] = useState(false);
  const location = useLocation();

  const isActive = (path: string) => location.pathname === path;

  return (
    <header className="fixed top-0 left-0 right-0 z-50 m-0 p-0">
      {/* Top bar */}
      <div className="hidden md:block bg-primary border-b border-primary-foreground/10">
        <div className="section-container flex items-center justify-between h-8">
          <nav className="hidden md:flex items-center gap-6">
            <Link to="/" className="text-xs text-primary-foreground/80 hover:text-primary-foreground transition-colors font-medium">
              Para você
            </Link>
            <Link to="/" className="text-xs text-primary-foreground/80 hover:text-primary-foreground transition-colors font-medium">
              Para empresas
            </Link>
            <Link to="/" className="text-xs text-primary-foreground/80 hover:text-primary-foreground transition-colors font-medium">
              Para operadoras
            </Link>
            <Link to="/contato" className="text-xs text-primary-foreground/80 hover:text-primary-foreground transition-colors font-medium">
              Quero aderir
            </Link>
          </nav>
          <div></div>
        </div>
      </div>

      {/* Main nav */}
      <div className="bg-primary">
        <div className="section-container flex items-center justify-between h-14">
          <Link to="/" className="flex items-center gap-1.5 font-extrabold text-xl">
            <span className="text-tim-red text-2xl">≡</span>
            <span className="text-primary-foreground text-2xl tracking-tight">TIM</span>
          </Link>

          <nav className="hidden md:flex items-center gap-6">
            <Link
              to="/"
              className={`text-sm font-medium transition-colors hover:text-primary-foreground ${
                isActive("/") ? "text-primary-foreground" : "text-primary-foreground/70"
              }`}
            >
              Início
            </Link>
            <Link
              to="/recarga"
              className={`text-sm font-medium transition-colors hover:text-primary-foreground ${
                isActive("/recarga") ? "text-primary-foreground" : "text-primary-foreground/70"
              }`}
            >
              Recarga
            </Link>
            <Link
              to="/sobre"
              className={`text-sm font-medium transition-colors hover:text-primary-foreground ${
                isActive("/sobre") ? "text-primary-foreground" : "text-primary-foreground/70"
              }`}
            >
              Sobre a TIM
            </Link>
            <Link
              to="/contato"
              className={`text-sm font-medium transition-colors hover:text-primary-foreground ${
                isActive("/contato") ? "text-primary-foreground" : "text-primary-foreground/70"
              }`}
            >
              Contato
            </Link>
            <Search className="w-5 h-5 text-primary-foreground/70 hover:text-primary-foreground cursor-pointer transition-colors" />
          </nav>

          <button className="md:hidden text-primary-foreground" aria-label="Menu" onClick={() => setMobileOpen(!mobileOpen)}>
            <Menu className="w-6 h-6" />
          </button>
        </div>
      </div>

      {/* Mobile menu */}
      {mobileOpen && (
        <div className="md:hidden bg-primary border-t border-primary-foreground/10 p-4">
          <nav className="flex flex-col gap-3">
            <Link to="/" className="text-sm text-primary-foreground py-2" onClick={() => setMobileOpen(false)}>Início</Link>
            <Link to="/recarga" className="text-sm text-primary-foreground py-2" onClick={() => setMobileOpen(false)}>Recarga</Link>
            <Link to="/sobre" className="text-sm text-primary-foreground py-2" onClick={() => setMobileOpen(false)}>Sobre a TIM</Link>
            <Link to="/contato" className="text-sm text-primary-foreground py-2" onClick={() => setMobileOpen(false)}>Contato</Link>
          </nav>
        </div>
      )}
    </header>
  );
}
