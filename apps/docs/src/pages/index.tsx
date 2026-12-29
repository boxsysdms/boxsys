import Link from "@docusaurus/Link";
import Translate, { translate } from "@docusaurus/Translate";
import Heading from "@theme/Heading";
import Layout from "@theme/Layout";
import styles from "./index.module.css";

export default function Home() {
  return (
    <Layout
      title={translate({ id: "home.title", message: "Documentação" })}
      description={translate({
        id: "home.subtitle",
        message:
          "Guias para usar o BoxSys no dia a dia e para o instalar e integrar.",
      })}
    >
      <main className={styles.main}>
        <Heading as="h1" className={styles.title}>
          <Translate id="home.heading">Documentação do BoxSys</Translate>
        </Heading>
        <p className={styles.subtitle}>
          <Translate id="home.subtitle">
            Guias para usar o BoxSys no dia a dia e para o instalar e integrar.
          </Translate>
        </p>

        <div className={styles.groups}>
          <Link to="/users" className={styles.group}>
            <Heading as="h2">
              <Translate id="home.users.title">Utilizadores</Translate>
            </Heading>
            <p>
              <Translate id="home.users.description">
                Como usar o BoxSys, para utilizadores finais.
              </Translate>
            </p>
            <span className={styles.action}>
              <Translate id="home.users.action">Ver os guias</Translate>
            </span>
          </Link>

          <Link to="/developers" className={styles.group}>
            <Heading as="h2">
              <Translate id="home.developers.title">Desenvolvedores</Translate>
            </Heading>
            <p>
              <Translate id="home.developers.description">
                Deploy da solução, API e SDK.
              </Translate>
            </p>
            <span className={styles.action}>
              <Translate id="home.developers.action">
                Ver a documentação técnica
              </Translate>
            </span>
          </Link>
        </div>
      </main>
    </Layout>
  );
}
