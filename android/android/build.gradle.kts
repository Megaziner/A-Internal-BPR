allprojects {
    repositories { google(); mavenCentral() }
}
val rootBuild = rootProject.layout.projectDirectory.dir("../build")
rootProject.layout.buildDirectory.set(rootBuild)
subprojects {
    layout.buildDirectory.set(rootBuild.dir(name))
}
subprojects { evaluationDependsOn(":app") }
tasks.register<Delete>("clean") { delete(rootProject.layout.buildDirectory) }
